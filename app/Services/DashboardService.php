<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Dashboard numbers are always computed from the database, scoped to what the user may see. */
class DashboardService
{
    /** @return array<string, mixed> */
    public function stats(User $user): array
    {
        $base = fn (): Builder => Shipment::query()->visibleTo($user);
        $terminal = [ShipmentStatus::DELIVERED->value, ShipmentStatus::CANCELLED->value];

        $total = $base()->count();
        $nonCancelled = $base()->where('status', '!=', ShipmentStatus::CANCELLED->value)->count();
        $delivered = $base()->where('status', ShipmentStatus::DELIVERED->value)->count();
        $deliveredOnTime = $base()->where('status', ShipmentStatus::DELIVERED->value)->where('is_delayed', false)->count();
        $delayedTotal = $base()->where('is_delayed', true)->where('status', '!=', ShipmentStatus::CANCELLED->value)->count();
        $withExceptions = $base()->whereHas('exceptions')->count();

        $byStatus = $base()->selectRaw('status, count(*) as total')->groupBy('status')->get()
            ->mapWithKeys(fn ($r) => [$r->status->value => (int) $r->total])->all();

        $byMode = $base()->selectRaw('transport_mode, count(*) as total')->groupBy('transport_mode')->get()
            ->mapWithKeys(fn ($r) => [$r->transport_mode->value => (int) $r->total])->all();

        $byCarrier = $base()->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->selectRaw('carriers.name as carrier_name, count(*) as total')->groupBy('carriers.name')
            ->orderByDesc('total')->get()
            ->map(fn ($r) => ['carrier' => $r->carrier_name, 'total' => (int) $r->total])->all();

        $openExceptionsQuery = ShipmentException::query()
            ->whereIn('status', [ExceptionStatus::OPEN->value, ExceptionStatus::INVESTIGATING->value])
            ->whereHas('shipment', fn (Builder $q) => $q->visibleTo($user));

        $resolved = ShipmentException::query()->where('status', ExceptionStatus::RESOLVED->value)
            ->whereNotNull('resolved_at')
            ->whereHas('shipment', fn (Builder $q) => $q->visibleTo($user))
            ->limit(1000)->get(['detected_at', 'resolved_at']);

        $avgResolution = $resolved->isEmpty() ? 0.0 : round(
            $resolved->avg(fn ($e) => ($e->resolved_at->getTimestamp() - $e->detected_at->getTimestamp()) / 3600), 1
        );

        return [
            'kpis' => [
                'total' => $total,
                'in_transit' => $byStatus[ShipmentStatus::IN_TRANSIT->value] ?? 0,
                'delivered' => $delivered,
                'delayed' => $base()->where('is_delayed', true)->whereNotIn('status', $terminal)->count(),
                'open_exceptions' => $openExceptionsQuery->count(),
                'delay_rate' => $nonCancelled ? round($delayedTotal / $nonCancelled * 100, 1) : 0.0,
                'exception_rate' => $nonCancelled ? round($withExceptions / $nonCancelled * 100, 1) : 0.0,
                'on_time_delivery_rate' => $delivered ? round($deliveredOnTime / $delivered * 100, 1) : 0.0,
                'avg_delay_hours' => round((float) $base()->where('is_delayed', true)->avg('delay_hours'), 1),
                'avg_exception_resolution_hours' => $avgResolution,
            ],
            'by_status' => $byStatus,
            'by_mode' => $byMode,
            'by_carrier' => $byCarrier,
            'map_points' => $this->mapPoints($user, $terminal),
            'attention' => $base()->with(['carrier', 'origin', 'destination'])
                ->where(function (Builder $q) {
                    $q->where('is_delayed', true)->orWhereHas('exceptions', fn (Builder $e) => $e->where('status', '!=', ExceptionStatus::RESOLVED->value));
                })
                ->whereNotIn('status', $terminal)
                ->orderByDesc('delay_hours')->limit(6)->get()
                ->map(fn (Shipment $s) => [
                    'id' => $s->id,
                    'number' => $s->shipment_number,
                    'route' => $s->origin->name.' → '.$s->destination->name,
                    'delay_hours' => $s->delay_hours,
                    'severity' => $s->delay_severity?->value,
                    'open_exceptions' => $s->exceptions()->where('status', '!=', ExceptionStatus::RESOLVED->value)->count(),
                ])->all(),
            'recent' => $base()->with(['customer', 'carrier', 'origin', 'destination'])
                ->latest('id')->limit(8)->get()
                ->map(fn (Shipment $s) => [
                    'id' => $s->id,
                    'number' => $s->shipment_number,
                    'customer' => $s->customer->name,
                    'route' => $s->origin->name.' → '.$s->destination->name,
                    'mode' => $s->transport_mode->value,
                    'carrier' => $s->carrier->name,
                    'status' => $s->status->value,
                    'eta' => $s->estimated_arrival_at?->translatedFormat('d M Y H:i'),
                    'delay_hours' => $s->delay_hours,
                    'severity' => $s->delay_severity?->value,
                ])->all(),
        ];
    }

    /** @param array<int, string> $terminal */
    private function mapPoints(User $user, array $terminal): array
    {
        return Shipment::query()->visibleTo($user)
            ->whereNotIn('status', $terminal)
            ->with(['origin', 'destination', 'trackingEvents'])
            ->latest('id')->limit(150)->get()
            ->map(function (Shipment $s) {
                $pos = $s->lastKnownPosition($s->trackingEvents);

                return [
                    'id' => $s->id,
                    'number' => $s->shipment_number,
                    'status' => $s->status->value,
                    'mode' => $s->transport_mode->value,
                    'severity' => $s->delay_severity?->value,
                    'origin' => ['name' => $s->origin->name, 'lat' => $s->origin->latitude, 'lng' => $s->origin->longitude],
                    'destination' => ['name' => $s->destination->name, 'lat' => $s->destination->latitude, 'lng' => $s->destination->longitude],
                    'current' => ['name' => $pos['location_name'], 'lat' => $pos['latitude'], 'lng' => $pos['longitude'], 'at' => $pos['at']],
                ];
            })->all();
    }
}
