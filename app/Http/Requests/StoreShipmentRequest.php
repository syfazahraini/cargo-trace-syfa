<?php

namespace App\Http\Requests;

use App\Enums\TransportMode;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Shipment::class);
    }

    protected function prepareForValidation(): void
    {
        // Drop blank item rows coming from the HTML form.
        if (is_array($this->input('items'))) {
            $this->merge([
                'items' => array_values(array_filter(
                    $this->input('items'),
                    fn ($row) => is_array($row) && trim((string) ($row['description'] ?? '')) !== ''
                )),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'request_id' => ['nullable', 'integer', 'exists:shipment_requests,id'],
            'shipment_number' => ['nullable', 'string', 'max:40', 'unique:shipments,shipment_number'],
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['required', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_id' => ['required', 'exists:locations,id', 'different:destination_id'],
            'destination_id' => ['required', 'exists:locations,id'],
            'operator_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['admin', 'operator'])],
            'transport_mode' => ['required', Rule::enum(TransportMode::class)],
            'cargo_type' => ['required', 'string', 'max:80'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'volume_cbm' => ['nullable', 'numeric', 'gt:0', 'max:100000000'],
            'expected_departure_at' => ['required', 'date'],
            'expected_arrival_at' => ['required', 'date', 'after:expected_departure_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'gt:0'],
        ];
    }
}
