<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentItemFactory extends Factory
{
    protected $model = ShipmentItem::class;

    public function definition(): array
    {
        return [
            'shipment_id'    => Shipment::factory(),
            'sku'            => strtoupper($this->faker->bothify('??-####')),
            'name'           => $this->faker->words(3, true),
            'description'    => $this->faker->sentence(),
            'quantity'       => $this->faker->numberBetween(1, 100),
            'unit'           => $this->faker->randomElement(['PCS', 'KG', 'BOX', 'CBM']),
            'weight'         => $this->faker->randomFloat(2, 0.1, 500.0),
            'volume'         => $this->faker->randomFloat(3, 0.001, 50.0),
            'declared_value' => $this->faker->randomFloat(2, 10, 50000),
            'hs_code'        => null,
        ];
    }
}
