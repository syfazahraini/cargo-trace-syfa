<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\Severity;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Support\Label;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly AuditService $audit,
        private readonly NotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function report(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $exception = new ShipmentException([
                'type' => $data['type'],
                'severity' => $data['severity'],
                'description' => $data['description'] ?? null,
            ]);
            $exception->shipment_id = $shipment->id;
            $exception->status = ExceptionStatus::OPEN;
            $exception->detected_at = now();
            $exception->reported_by = $actor->id;
            $exception->save();

            // A reported problem may move the estimated arrival; the original target stays for the delay rule.
            if (! empty($data['estimated_arrival_at']) && ! $shipment->status->isTerminal()) {
                $old = $shipment->estimated_arrival_at?->toDateTimeString();
                $shipment->estimated_arrival_at = \Illuminate\Support\Carbon::parse($data['estimated_arrival_at'])->setTimezone(config('app.timezone'));
                $shipment->save();
                $this->shipments->refreshDelay($shipment, $actor);
                $this->audit->log($actor, 'shipment.eta_changed', $shipment, null, ['estimated_arrival_at' => $old], [
                    'estimated_arrival_at' => $shipment->estimated_arrival_at->toDateTimeString(),
                ]);
            }

            // The exception also appears on the shipment timeline (flagged so the UI can highlight it).
            $this->shipments->recordEvent(
                $shipment, $exception->type->value, now(),
                $exception->description ?: __('Exception reported: :type', ['type' => Label::of($exception->type)]),
                $actor, $shipment->lastKnownPosition() + ['is_exception' => true]
            );

            $this->audit->log($actor, 'exception.created', $exception, null, [], [
                'shipment_id' => $shipment->id, 'type' => $exception->type->value, 'severity' => $exception->severity->value,
            ]);

            $this->notifications->notifyStakeholders(
                $shipment, 'EXCEPTION',
                __('Exception on :number: :type', ['number' => $shipment->shipment_number, 'type' => Label::of($exception->type)]),
                __('Severity :severity.', ['severity' => Label::of($exception->severity)]).' '.($exception->description ?? ''),
                $actor
            );

            return $exception;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $old = ['status' => $exception->status->value, 'severity' => $exception->severity->value];
            $statusChanged = false;

            if (isset($data['status'])) {
                $to = ExceptionStatus::from($data['status']);

                if ($to !== $exception->status) {
                    if (! $exception->status->canTransitionTo($to)) {
                        $allowed = implode(', ', array_map(fn (ExceptionStatus $s) => Label::of($s), $exception->status->allowedTransitions())) ?: __('none');

                        throw ValidationException::withMessages([
                            'status' => [__('Invalid exception transition: :from to :to. Allowed: :allowed.', ['from' => Label::of($exception->status), 'to' => Label::of($to), 'allowed' => $allowed])],
                        ]);
                    }

                    $exception->status = $to;
                    $statusChanged = true;

                    if ($to === ExceptionStatus::RESOLVED) {
                        $exception->resolved_at = now();
                        $exception->resolved_by = $actor->id;
                    }
                }
            }

            if (isset($data['severity'])) {
                $exception->severity = Severity::from($data['severity']);
            }
            if (array_key_exists('description', $data)) {
                $exception->description = $data['description'];
            }
            if (array_key_exists('resolution_note', $data)) {
                $exception->resolution_note = $data['resolution_note'];
            }

            $exception->save();

            $this->audit->log($actor, 'exception.updated', $exception, null, $old, [
                'status' => $exception->status->value, 'severity' => $exception->severity->value,
            ]);

            $shipment = $exception->shipment;

            // A status change also appears on the shipment timeline (mirroring report()),
            // so "kendala sudah diatasi" is visible in the timeline, not only in the audit log.
            if ($statusChanged) {
                $note = $exception->resolution_note ?: $exception->description;
                $description = $exception->status === ExceptionStatus::RESOLVED
                    ? __('Exception :type resolved: :note', ['type' => Label::of($exception->type), 'note' => $note ?: Label::of($exception->type)])
                    : __('Exception :type is now :status.', ['type' => Label::of($exception->type), 'status' => Label::of($exception->status)]);

                $this->shipments->recordEvent(
                    $shipment, $exception->type->value, now(), $description,
                    $actor, $shipment->lastKnownPosition() + ['is_exception' => true]
                );
            }

            $this->notifications->notifyCustomer(
                $shipment, 'EXCEPTION',
                __('Exception update on :number', ['number' => $shipment->shipment_number]),
                __(':type is now :status.', ['type' => Label::of($exception->type), 'status' => Label::of($exception->status)])
            );

            return $exception;
        });
    }
}
