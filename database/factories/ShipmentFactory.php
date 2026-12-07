<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        $expectedDeparture = now()->subDays(2);
        $expectedArrival = now()->addDays(5);

        return [
            'shipment_number' => 'SC-' . now()->year . '-' . fake()->unique()->numerify('####'),
            'reference_number' => 'REF-' . fake()->numerify('######'),
            'customer_id' => User::factory(),
            'carrier_id' => Carrier::factory(),
            'origin_location_id' => Location::factory(),
            'destination_location_id' => Location::factory(),
            'created_by' => User::factory(['role' => User::ROLE_LOGISTICS_OPERATOR]),
            'cargo_type' => 'General Cargo',
            'total_weight' => 1500.00,
            'total_volume' => 12.500,
            'expected_departure' => $expectedDeparture,
            'actual_departure' => null,
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $expectedArrival,
            'actual_arrival' => null,
            'status' => Shipment::STATUS_CREATED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => null,
            'delay_reason' => null,
            'notes' => null,
        ];
    }
}
