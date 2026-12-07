<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimulateTrackingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'progress_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'complete_delivery' => ['nullable', 'boolean'],
        ];
    }
}
