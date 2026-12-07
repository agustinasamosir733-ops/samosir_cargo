<?php

namespace App\Http\Requests;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');
        $carrierId = is_object($carrier) ? $carrier->id : $carrier;

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:32', Rule::unique('carriers', 'code')->ignore($carrierId)],
            'mode' => ['required', 'string', Rule::in([
                Carrier::MODE_SEA,
                Carrier::MODE_AIR,
                Carrier::MODE_LAND,
                Carrier::MODE_MULTIMODAL,
            ])],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'tracking_url_template' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
