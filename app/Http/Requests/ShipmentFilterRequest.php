<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Shipment::class);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
            'carrier_id' => ['nullable', 'integer'],
            'origin_id' => ['nullable', 'integer'],
            'destination_id' => ['nullable', 'integer'],
            'transport_mode' => ['nullable', Rule::enum(TransportMode::class)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'delay' => ['nullable', 'in:delayed,on_time'],
            'sort' => ['nullable', Rule::in(Shipment::SORTABLE)],
            'direction' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
