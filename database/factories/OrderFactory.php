<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'warehouse_id' => Warehouse::factory(),
            'order_number' => 'SO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
            'status' => Order::STATUS_PENDING,
            'customer_name' => $this->faker->name(),
            'customer_email' => $this->faker->safeEmail(),
            'total_amount' => 0,
            'created_by' => User::factory(),
        ];
    }
}
