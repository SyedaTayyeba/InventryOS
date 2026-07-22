<?php

namespace Database\Factories;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionPlanFactory extends Factory
{
    protected $model = SubscriptionPlan::class;

    public function definition(): array
    {
        return [
            'name' => 'Starter',
            'slug' => 'starter-' . $this->faker->unique()->numberBetween(1000, 9999),
            'max_warehouses' => 2,
            'max_products' => 100,
            'max_users' => 5,
            'monthly_price' => 29.00,
            'is_active' => true,
        ];
    }
}
