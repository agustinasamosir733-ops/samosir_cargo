<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() || $this->user()?->isOperator();
    }

    public function rules(): array
    {
        return [
            'event_type' => [
                'required',
                'string',
                Rule::in([
                    TrackingEvent::TYPE_STATUS_UPDATE,
                    TrackingEvent::TYPE_DEPARTED,
                    TrackingEvent::TYPE_ARRIVED_HUB,
                    TrackingEvent::TYPE_CUSTOMS_CHECK,
                    TrackingEvent::TYPE_IN_TRANSIT,
                    TrackingEvent::TYPE_OUT_FOR_DELIVERY,
                    TrackingEvent::TYPE_DELIVERED,
                    TrackingEvent::TYPE_EXCEPTION,
                    TrackingEvent::TYPE_GPS_PING,
                ]),
            ],
            'tracking_source' => ['nullable', 'string', Rule::in(TrackingEvent::SOURCES)],
            'is_simulation' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', Rule::in(Shipment::STATUSES)],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'location_name' => ['required_without_all:location_id,location', 'nullable', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:180'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0', 'max:1500'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'description' => ['required', 'string', 'max:2000'],
            'event_time' => ['nullable', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
            'delay_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
