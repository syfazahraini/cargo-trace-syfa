<?php

namespace App\Http\Requests;

use App\Enums\ExceptionStatus;
use App\Enums\Severity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageExceptions', $this->route('exception')->shipment);
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(ExceptionStatus::class)],
            'severity' => ['sometimes', Rule::enum(Severity::class)],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'resolution_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
