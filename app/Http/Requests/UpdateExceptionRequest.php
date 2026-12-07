<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(ShipmentException::STATUSES)],
            'severity' => ['nullable', 'string', Rule::in([
                ShipmentException::SEVERITY_LOW,
                ShipmentException::SEVERITY_MEDIUM,
                ShipmentException::SEVERITY_HIGH,
            ])],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
            'resolved_at' => ['nullable', 'date'],
        ];
    }
}
