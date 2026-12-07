<?php

namespace Database\Factories;

use App\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carrier>
 */
class CarrierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company() . ' Logistics',
            'code' => strtoupper(fake()->unique()->lexify('CR????')),
            'mode' => fake()->randomElement([Carrier::MODE_SEA, Carrier::MODE_AIR, Carrier::MODE_LAND, Carrier::MODE_MULTIMODAL]),
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'tracking_url_template' => null,
            'is_active' => true,
        ];
    }
}
