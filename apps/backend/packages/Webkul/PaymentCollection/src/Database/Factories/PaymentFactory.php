<?php

namespace Webkul\PaymentCollection\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\PaymentCollection\Models\Payment;
use Webkul\Sales\Models\Order;
use Webkul\User\Models\Admin;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'shop_id' => null,
            'collected_by' => Admin::factory(),
            'amount' => $this->faker->randomFloat(2, 100, 10000),
            'payment_mode' => $this->faker->randomElement(['cash', 'upi', 'bank_transfer']),
            'reference_no' => $this->faker->bothify('REF-####-????'),
            'payment_date' => $this->faker->date(),
            'notes' => $this->faker->sentence(),
        ];
    }
}
