<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->company();

        return [
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name) . '-' . $this->faker->unique()->numberBetween(1000, 9999),
            'owner_email' => $this->faker->unique()->safeEmail(),
            'status' => 'active',
            'settings' => ['currency' => 'PKR', 'timezone' => 'Asia/Karachi'],
        ];
    }
}
