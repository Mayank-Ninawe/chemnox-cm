<?php

namespace Webkul\MobileApi\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\MobileApi\Models\GtinProduct;

class GtinProductFactory extends Factory
{
    protected $model = GtinProduct::class;

    public function definition(): array
    {
        return [
            'gtin' => strtoupper($this->faker->bothify('CNX-####')),
            'type' => $this->faker->randomElement(['EAN', 'UPC', 'QR']),
            'product_id' => null,
            'product_name' => $this->faker->word().' '.$this->faker->word(),
            'brand' => $this->faker->company(),
            'description' => $this->faker->sentence(),
            'image_url' => null,
            'price' => $this->faker->randomFloat(2, 10, 9999),
            'metadata' => null,
        ];
    }
}
