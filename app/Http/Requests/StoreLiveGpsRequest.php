<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLiveGpsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location' => ['nullable', 'string', 'max:180'],
            'location_name' => ['nullable', 'string', 'max:180'],
            'status' => ['nullable', 'string', Rule::in(Shipment::STATUSES)],
            'description' => ['nullable', 'string', 'max:2000'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0', 'max:1500'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'event_time' => ['nullable', 'date'],
        ];
    }
}
