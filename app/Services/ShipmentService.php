<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Label;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private readonly EtaService $eta,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $filters */
    public function search(User $user, array $filters): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'] ?? null, Shipment::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 1), 100);

        return Shipment::query()
            ->visibleTo($user)
            ->filter($filters)
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function nextNumber(): string
    {
        do {
            $number = 'CT-'.now()->format('Y').'-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (Shipment::where('shipment_number', $number)->exists());

        return $number;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $shipment = new Shipment($data);
            $shipment->shipment_number = $data['shipment_number'] ?? $this->nextNumber();
            $shipment->status = ShipmentStatus::CREATED;
            $shipment->estimated_arrival_at = $shipment->expected_arrival_at;
            $shipment->created_by = $actor->id;

            if (! $shipment->operator_id && $actor->isOperator()) {
                $shipment->operator_id = $actor->id;
            }

            $shipment->save();

            foreach ($items as $item) {
                $shipment->items()->create(Arr::only($item, ['description', 'quantity', 'weight_kg']));
            }

            $shipment->load('origin');
            $this->recordEvent($shipment, 'CREATED', now(), __('Shipment created.'), $actor);
            $this->eta->apply($shipment);

            $this->audit->log($actor, 'shipment.created', $shipment, null, [], ['shipment_number' => $shipment->shipment_number]);
            $this->notifications->notifyCustomer($shipment, 'STATUS', __('Shipment :number created', ['number' => $shipment->shipment_number]), __('Your shipment has been registered.'));

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $newStatus = isset($data['status']) ? ShipmentStatus::from($data['status']) : null;
            $items = $data['items'] ?? null;
            unset($data['status'], $data['items']);

            $shipment->fill($data);
            $old = Arr::only($shipment->getOriginal(), array_keys($shipment->getDirty()));
            $shipment->save();
            $new = Arr::only($shipment->getAttributes(), array_keys($old));

            if ($items !== null) {
                $shipment->items()->delete();
                foreach ($items as $item) {
                    $shipment->items()->create(Arr::only($item, ['description', 'quantity', 'weight_kg']));
                }
            }

            if ($old) {
                $this->audit->log($actor, 'shipment.updated', $shipment, null, $old, $new);
            }

            if ($newStatus !== null && $newStatus !== $shipment->status) {
                $this->changeStatus($shipment, $newStatus, $actor);
            } else {
                $this->refreshDelay($shipment, $actor);
            }

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        $number = $shipment->shipment_number;
        $id = $shipment->id;

        DB::transaction(function () use ($shipment, $actor, $number, $id) {
            $shipment->delete();
            $this->audit->log($actor, 'shipment.deleted', 'Shipment', $id, ['shipment_number' => $number]);
        });
    }

    /**
     * Move a shipment to a new status. The lifecycle is enforced here (backend), never in the UI only:
     * CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED (CANCELLED only before pickup).
     */
    /** Tell the customer, operator and admins (except the actor) about a progress update. */
    public function notifyProgress(Shipment $shipment, string $event, User $actor, ?string $note = null): void
    {
        $title = __('Update on :number: :event', ['number' => $shipment->shipment_number, 'event' => Label::of($event)]);
        $this->notifications->notifyStakeholders($shipment, 'STATUS', $title, $note ?: $title, $actor);
    }

    public function changeStatus(Shipment $shipment, ShipmentStatus $to, User $actor, ?Carbon $at = null, bool $recordEvent = true): Shipment
    {
        $from = $shipment->status;

        if ($from === $to) {
            return $shipment;
        }

        if (! $from->canTransitionTo($to)) {
            $allowed = implode(', ', array_map(fn (ShipmentStatus $s) => Label::of($s), $from->allowedTransitions())) ?: __('none (terminal status)');

            throw ValidationException::withMessages([
                'status' => [__('Invalid status transition: :from to :to. Allowed next status: :allowed.', [
                    'from' => Label::of($from), 'to' => Label::of($to), 'allowed' => $allowed,
                ])],
            ]);
        }

        $at ??= now();
        $shipment->status = $to;

        if ($to === ShipmentStatus::DELIVERED) {
            $shipment->delivered_at = $at;
        }

        $shipment->save();

        if ($recordEvent) {
            $this->recordEvent($shipment, $to->value, $at, __('Status changed from :from to :to.', ['from' => Label::of($from), 'to' => Label::of($to)]), $actor);
            $this->notifyProgress($shipment, $to->value, $actor);
        }

        $this->audit->log($actor, 'shipment.status_changed', $shipment, null, ['status' => $from->value], ['status' => $to->value]);
        $this->notifications->notifyCustomer(
            $shipment, 'STATUS',
            __('Shipment :number: :status', ['number' => $shipment->shipment_number, 'status' => Label::of($to)]),
            __('Status changed from :from to :to.', ['from' => Label::of($from), 'to' => Label::of($to)])
        );
        $this->refreshDelay($shipment, $actor);

        return $shipment;
    }

    /** Re-evaluate delay; notify stakeholders when severity changes to a worse delayed state. */
    public function refreshDelay(Shipment $shipment, ?User $actor = null): array
    {
        $oldSeverity = $shipment->delay_severity;
        $result = $this->eta->apply($shipment);

        if ($result['is_delayed'] && $result['severity'] !== $oldSeverity && $shipment->status !== ShipmentStatus::DELIVERED) {
            $this->notifications->notifyStakeholders(
                $shipment,
                $result['threshold_breached'] ? 'DELAY_ALERT' : 'DELAY',
                __('Shipment :number delayed (:severity)', ['number' => $shipment->shipment_number, 'severity' => Label::of($result['severity'])]),
                $result['reason'],
                $actor
            );
        }

        return $result;
    }

    /** Create a tracking event. Events are append-only history; they are never edited or overwritten. */
    public function recordEvent(Shipment $shipment, string $type, Carbon $at, ?string $description, ?User $actor, array $extra = []): TrackingEvent
    {
        $position = $extra ?: $shipment->lastKnownPosition();

        return $shipment->trackingEvents()->create([
            'event_type' => $type,
            'status' => $shipment->status->value,
            'occurred_at' => $at,
            'location_id' => $position['location_id'] ?? null,
            'location_name' => $position['location_name'] ?? null,
            'latitude' => $position['latitude'] ?? null,
            'longitude' => $position['longitude'] ?? null,
            'description' => $description,
            'is_exception' => $extra['is_exception'] ?? false,
            'eta_snapshot' => $shipment->estimated_arrival_at,
            'created_by' => $actor?->id,
        ]);
    }
}
