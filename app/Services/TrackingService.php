<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Label;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly AuditService $audit,
    ) {}

    /** @param array<string, mixed> $data */
    public function add(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($shipment->status->isTerminal()) {
                throw ValidationException::withMessages([
                    'event_type' => [__('Shipment is already :status; no more tracking events can be added.', ['status' => Label::of($shipment->status)])],
                ]);
            }

            $occurredAt = Carbon::parse($data['occurred_at'])->setTimezone(config('app.timezone'));

            if ($occurredAt->gt(now()->addMinutes(5))) {
                throw ValidationException::withMessages(['occurred_at' => [__('The event time cannot be in the future.')]]);
            }

            $latest = $shipment->trackingEvents()->max('occurred_at');
            if ($latest !== null && $occurredAt->lt(Carbon::parse($latest))) {
                throw ValidationException::withMessages([
                    'occurred_at' => [__('The event time cannot be earlier than the latest event (:time).', ['time' => Carbon::parse($latest)->format('Y-m-d H:i')])],
                ]);
            }

            // A status can be given explicitly or implied by the event type (e.g. event_type = BOOKED).
            $status = ! empty($data['status'])
                ? ShipmentStatus::from($data['status'])
                : ShipmentStatus::tryFrom($data['event_type']);

            if ($status !== null && $status !== $shipment->status) {
                $this->shipments->changeStatus($shipment, $status, $actor, $occurredAt, false);
            }

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->estimated_arrival_at = Carbon::parse($data['estimated_arrival_at'])->setTimezone(config('app.timezone'));
                $shipment->save();
            }

            $position = [
                'location_id' => $data['location_id'] ?? null,
                'location_name' => $data['location_name'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ];

            if ($position['location_id'] && ($location = Location::find($position['location_id']))) {
                $position['location_name'] ??= $location->name;
                $position['latitude'] ??= $location->latitude;
                $position['longitude'] ??= $location->longitude;
            }

            $event = $this->shipments->recordEvent(
                $shipment, $data['event_type'], $occurredAt, $data['description'] ?? null, $actor,
                $position + ['is_exception' => false]
            );

            $this->shipments->refreshDelay($shipment, $actor);
            $this->shipments->notifyProgress($shipment, $event->event_type, $actor, $data['description'] ?? null);
            $this->audit->log($actor, 'tracking.added', $event, null, [], [
                'shipment_id' => $shipment->id, 'event_type' => $event->event_type, 'occurred_at' => $occurredAt->toDateTimeString(),
            ]);

            return $event;
        });
    }
}
