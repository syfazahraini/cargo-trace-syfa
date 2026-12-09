<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    /** Allowed event types: every shipment status plus operational milestones. */
    public const MILESTONES = ['LOCATION_UPDATE', 'DEPARTED_PORT', 'ARRIVED_PORT', 'CUSTOMS_CLEARED', 'AWAITING_DEPARTURE', 'DEPARTED', 'ARRIVED_TRANSIT', 'ARRIVED_DESTINATION', 'AT_AIRPORT', 'AT_SORTING_CENTER', 'EN_ROUTE', 'HELD', 'OUT_FOR_DELIVERY'];

    protected $fillable = [
        'shipment_id', 'event_type', 'status', 'occurred_at', 'location_id', 'location_name',
        'latitude', 'longitude', 'description', 'is_exception', 'eta_snapshot', 'created_by',
    ];

    /** @return array<int, string> */
    public static function types(): array
    {
        return array_merge(ShipmentStatus::values(), self::MILESTONES);
    }

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'eta_snapshot' => 'datetime',
            'is_exception' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
