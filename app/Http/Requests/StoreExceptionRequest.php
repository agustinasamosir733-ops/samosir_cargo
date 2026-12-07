<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(ShipmentException::TYPES)],
            'severity' => ['required', 'string', Rule::in([
                ShipmentException::SEVERITY_LOW,
                ShipmentException::SEVERITY_MEDIUM,
                ShipmentException::SEVERITY_HIGH,
            ])],
            'status' => ['nullable', 'string', Rule::in([
                ShipmentException::STATUS_OPEN,
                ShipmentException::STATUS_INVESTIGATING,
            ])],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date'],
            'location_name' => ['nullable', 'string', 'max:180'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }
}
