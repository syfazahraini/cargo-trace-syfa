<?php

namespace App\Models;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Shipment extends Model
{
    use HasFactory;

    public const SORTABLE = [
        'shipment_number', 'status', 'expected_departure_at', 'expected_arrival_at', 'delay_hours', 'created_at',
    ];

    /**
     * Mass-assignment protection: status, delay fields, delivered_at, estimated_arrival_at and created_by
     * are NOT fillable. They can only be changed through the service layer (business rules).
     */
    protected $fillable = [
        'shipment_number', 'customer_id', 'carrier_id', 'origin_id', 'destination_id', 'operator_id',
        'transport_mode', 'cargo_type', 'weight_kg', 'volume_cbm',
        'expected_departure_at', 'expected_arrival_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'transport_mode' => TransportMode::class,
            'delay_severity' => Severity::class,
            'expected_departure_at' => 'datetime',
            'expected_arrival_at' => 'datetime',
            'estimated_arrival_at' => 'datetime',
            'delivered_at' => 'datetime',
            'is_delayed' => 'boolean',
            'delay_hours' => 'float',
            'weight_kg' => 'float',
            'volume_cbm' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /** Newest tracking event, shown as the latest progress in the shipment list. */
    public function latestEvent(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany(['occurred_at', 'id']);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderByDesc('detected_at');
    }

    /** Customers only see their own shipments; staff see all. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer() ? $query->where('shipments.customer_id', $user->id) : $query;
    }

    /** @param array<string, mixed> $f */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['q'] ?? null, function (Builder $q, string $v) {
                $q->where(function (Builder $w) use ($v) {
                    $w->where('shipment_number', 'like', "%{$v}%")
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$v}%"));
                });
            })
            ->when($f['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($f['carrier_id'] ?? null, fn (Builder $q, $v) => $q->where('carrier_id', $v))
            ->when($f['origin_id'] ?? null, fn (Builder $q, $v) => $q->where('origin_id', $v))
            ->when($f['destination_id'] ?? null, fn (Builder $q, $v) => $q->where('destination_id', $v))
            ->when($f['transport_mode'] ?? null, fn (Builder $q, $v) => $q->where('transport_mode', $v))
            ->when($f['date_from'] ?? null, fn (Builder $q, $v) => $q->whereDate('expected_departure_at', '>=', $v))
            ->when($f['date_to'] ?? null, fn (Builder $q, $v) => $q->whereDate('expected_departure_at', '<=', $v))
            ->when(($f['delay'] ?? null) === 'delayed', fn (Builder $q) => $q->where('is_delayed', true))
            ->when(($f['delay'] ?? null) === 'on_time', fn (Builder $q) => $q->where('is_delayed', false));
    }

    /**
     * Last known position of the cargo: the newest tracking event that carries coordinates,
     * falling back to the origin location.
     *
     * @param  Collection<int, TrackingEvent>|null  $events  pass an already loaded collection to avoid a query
     * @return array{location_id: ?int, location_name: ?string, latitude: ?float, longitude: ?float, at: ?string, source: string}
     */
    public function lastKnownPosition(?Collection $events = null): array
    {
        $events ??= $this->trackingEvents()
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->reorder()->orderByDesc('occurred_at')->orderByDesc('id')->limit(1)->get();

        $event = $events
            ->filter(fn (TrackingEvent $e) => $e->latitude !== null && $e->longitude !== null)
            ->sortBy([['occurred_at', 'desc'], ['id', 'desc']])
            ->first();

        if ($event) {
            return [
                'location_id' => $event->location_id,
                'location_name' => $event->location_name,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'at' => $event->occurred_at?->toIso8601String(),
                'source' => 'tracking',
            ];
        }

        $origin = $this->origin;

        return [
            'location_id' => $origin?->id,
            'location_name' => $origin?->name,
            'latitude' => $origin?->latitude,
            'longitude' => $origin?->longitude,
            'at' => null,
            'source' => 'origin',
        ];
    }
}
