<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Models\TrackingEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('addTracking', $this->route('shipment'));
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', Rule::in(TrackingEvent::types())],
            'status' => ['nullable', Rule::enum(ShipmentStatus::class)],
            'occurred_at' => ['required', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['nullable', 'string', 'max:500'],
            'estimated_arrival_at' => ['nullable', 'date'],
        ];
    }
}
