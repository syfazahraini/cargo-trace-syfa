<?php

namespace App\Http\Requests;

use App\Enums\TransportMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('carriers', 'name')->ignore($carrier)],
            'code' => ['required', 'string', 'alpha_num', 'max:12', Rule::unique('carriers', 'code')->ignore($carrier)],
            'mode' => ['required', Rule::enum(TransportMode::class)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }
}
