<?php

namespace App\Http\Requests;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('shipment'));
    }

    protected function prepareForValidation(): void
    {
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
            'shipment_number' => ['sometimes', 'string', 'max:40', Rule::unique('shipments', 'shipment_number')->ignore($this->route('shipment'))],
            'customer_id' => ['sometimes', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['sometimes', Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_id' => ['sometimes', 'exists:locations,id'],
            'destination_id' => ['sometimes', 'exists:locations,id'],
            'operator_id' => ['sometimes', 'nullable', Rule::exists('users', 'id')->whereIn('role', ['admin', 'operator'])],
            'transport_mode' => ['sometimes', Rule::enum(TransportMode::class)],
            'cargo_type' => ['sometimes', 'string', 'max:80'],
            'weight_kg' => ['sometimes', 'numeric', 'gt:0', 'max:100000000'],
            'volume_cbm' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:100000000'],
            'expected_departure_at' => ['sometimes', 'date'],
            'expected_arrival_at' => ['sometimes', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'status' => ['sometimes', Rule::enum(ShipmentStatus::class)],
            'items' => ['sometimes', 'array', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'gt:0'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->hasAny(['expected_departure_at', 'expected_arrival_at', 'origin_id', 'destination_id'])) {
                return;
            }

            $shipment = $this->route('shipment');
            $departure = Carbon::parse($this->input('expected_departure_at', $shipment->expected_departure_at));
            $arrival = Carbon::parse($this->input('expected_arrival_at', $shipment->expected_arrival_at));

            if ($arrival->lte($departure)) {
                $v->errors()->add('expected_arrival_at', 'The expected arrival must be after the expected departure.');
            }

            $origin = $this->input('origin_id', $shipment->origin_id);
            $destination = $this->input('destination_id', $shipment->destination_id);

            if ((int) $origin === (int) $destination) {
                $v->errors()->add('destination_id', 'Origin and destination must be different.');
            }
        });
    }
}
