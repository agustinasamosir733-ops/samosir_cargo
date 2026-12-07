<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->city() . ' Terminal',
            'code' => strtoupper(fake()->unique()->lexify('LOC???')),
            'type' => fake()->randomElement([Location::TYPE_PORT, Location::TYPE_AIRPORT, Location::TYPE_HUB, Location::TYPE_WAREHOUSE]),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'country_code' => strtoupper(fake()->countryCode()),
            'latitude' => fake()->latitude(-50, 60),
            'longitude' => fake()->longitude(-120, 150),
            'timezone' => 'UTC',
            'is_active' => true,
        ];
    }
}
