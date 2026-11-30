<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer's request for a shipment, addressed to one operator who either rejects it or turns it into a shipment. */
class ShipmentRequest extends Model
{
    public const CARGO_TYPES = [
        'General cargo', 'Electronics', 'Textiles', 'Frozen food', 'Food & beverages', 'Medical supplies', 'Auto parts',
        'Industrial machinery', 'Chemicals', 'Furniture', 'Fragile goods', 'Documents & parcels', 'Other',
    ];

    /** customer_id, status and shipment_id are set by the application only. */
    protected $fillable = [
        'operator_id', 'origin_text', 'destination_text', 'transport_mode', 'cargo_type', 'weight_kg', 'volume_cbm',
        'preferred_departure_date', 'notes', 'response_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'transport_mode' => TransportMode::class,
            'preferred_departure_date' => 'date',
            'weight_kg' => 'decimal:2',
            'volume_cbm' => 'decimal:2',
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

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
