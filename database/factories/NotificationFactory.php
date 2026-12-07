<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            'shipment_id' => null,
            'type'        => $this->faker->randomElement(['SHIPMENT_CREATED', 'STATUS_UPDATED', 'EXCEPTION_RAISED']),
            'title'       => $this->faker->sentence(4),
            'message'     => $this->faker->sentence(10),
            'data'        => null,
            'read_at'     => null,
        ];
    }

    public function read(): static
    {
        return $this->state(['read_at' => now()]);
    }
}
