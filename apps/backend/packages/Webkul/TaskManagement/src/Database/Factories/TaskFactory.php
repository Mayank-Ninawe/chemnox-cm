<?php

namespace Webkul\TaskManagement\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\TaskManagement\Models\Task;
use Webkul\User\Models\Admin;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'assigned_by' => Admin::factory(),
            'assigned_to' => Admin::factory(),
            'category' => $this->faker->randomElement(['shop_visit', 'order_collection', 'payment_followup', 'demo_activity']),
            'priority' => $this->faker->randomElement(['low', 'medium', 'high']),
            'status' => 'pending',
            'deadline' => $this->faker->dateTimeBetween('+1 day', '+1 month'),
        ];
    }
}
