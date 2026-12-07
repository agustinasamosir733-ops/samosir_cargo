<?php

namespace App\Http\Requests;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        $location = $this->route('location');
        $locationId = is_object($location) ? $location->id : $location;

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:32', Rule::unique('locations', 'code')->ignore($locationId)],
            'type' => ['required', 'string', Rule::in([
                Location::TYPE_PORT,
                Location::TYPE_AIRPORT,
                Location::TYPE_WAREHOUSE,
                Location::TYPE_HUB,
                Location::TYPE_CITY,
            ])],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'string', 'size:2'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['required', 'string', 'max:64'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
