<?php

namespace Webkul\Dealer\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Dealer\Models\Dealer;

class DealerFactory extends Factory
{
    protected $model = Dealer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'mobile' => $this->faker->phoneNumber(),
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
            'shop_name' => $this->faker->company(),
            'address' => $this->faker->address(),
            'status' => 'active',
        ];
    }
}
