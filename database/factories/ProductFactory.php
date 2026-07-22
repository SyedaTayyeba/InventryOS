<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $cost = $this->faker->randomFloat(2, 5, 500);

        return [
            'company_id' => Company::factory(),
            'category_id' => null,
            'default_supplier_id' => null,
            'name' => ucfirst($this->faker->words(3, true)),
            'sku' => strtoupper($this->faker->unique()->bothify('SKU-####??')),
            'barcode' => $this->faker->unique()->ean13(),
            'brand' => $this->faker->company(),
            'description' => $this->faker->sentence(),
            'unit' => 'pcs',
            'cost_price' => $cost,
            'selling_price' => $cost * 1.4,
            'low_stock_threshold' => 10,
            'is_active' => true,
        ];
    }
}
