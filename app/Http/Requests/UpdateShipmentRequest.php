<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        $shipment = $this->route('shipment');
        $shipmentId = is_object($shipment) ? $shipment->id : $shipment;

        return [
            'shipment_number' => ['sometimes', 'string', 'max:50', Rule::unique('shipments', 'shipment_number')->ignore($shipmentId)],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'customer_id' => ['sometimes', 'integer', 'exists:users,id'],
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'integer', 'exists:locations,id', 'different:destination_location_id'],
            'destination_location_id' => ['sometimes', 'integer', 'exists:locations,id'],
            'cargo_type' => ['sometimes', 'string', 'max:80'],
            'total_weight' => ['sometimes', 'numeric', 'min:0.01'],
            'total_volume' => ['sometimes', 'numeric', 'min:0.001'],
            'expected_departure' => ['nullable', 'date'],
            'expected_arrival' => ['sometimes', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'status' => ['sometimes', 'string'],
            'delay_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.sku' => ['nullable', 'string', 'max:64'],
            'items.*.name' => ['required_with:items', 'string', 'max:150'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume' => ['nullable', 'numeric', 'min:0'],
            'items.*.declared_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $shipment = $this->route('shipment');
                if (! is_object($shipment)) {
                    return;
                }

                $originId = $this->has('origin_location_id')
                    ? (int) $this->input('origin_location_id')
                    : (int) $shipment->origin_location_id;

                $destinationId = $this->has('destination_location_id')
                    ? (int) $this->input('destination_location_id')
                    : (int) $shipment->destination_location_id;

                if ($originId > 0 && $originId === $destinationId) {
                    $validator->errors()->add(
                        'destination_location_id',
                        'The origin and destination locations must be different.'
                    );
                }
            },
        ];
    }
}
