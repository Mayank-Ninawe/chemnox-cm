<?php

namespace Webkul\Expense\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Expense\Models\Expense;
use Webkul\User\Models\Admin;

class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'user_id' => Admin::factory(),
            'approved_by' => null,
            'category' => $this->faker->randomElement(['travel', 'food', 'misc']),
            'amount' => $this->faker->randomFloat(2, 50, 5000),
            'description' => $this->faker->sentence(),
            'bill_image' => null,
            'expense_date' => $this->faker->date(),
            'status' => 'pending',
            'rejection_reason' => null,
            'approved_at' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_by' => Admin::factory(),
            'approved_at' => now(),
        ]);
    }

    public function rejected(?string $reason = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'rejected',
            'rejection_reason' => $reason ?? $this->faker->sentence(),
        ]);
    }
}
