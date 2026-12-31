<?php

namespace Webkul\ShopManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\ShopManagement\Models\Shop;
use Webkul\User\Models\Admin;

class ShopFactory extends Factory
{
    protected $model = Shop::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'mobile' => $this->faker->phoneNumber(),
            'address' => $this->faker->address(),
            'latitude' => $this->faker->latitude(),
            'longitude' => $this->faker->longitude(),
            'gps_address' => $this->faker->address(),
            'status' => 'active',
            'created_by' => Admin::factory(),
        ];
    }
}
