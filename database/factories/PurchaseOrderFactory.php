<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PurchaseOrderFactory extends Factory
{
    protected $model = PurchaseOrder::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'warehouse_id' => Warehouse::factory(),
            'supplier_id' => Supplier::factory(),
            'po_number' => 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
            'status' => PurchaseOrder::STATUS_DRAFT,
            'total_amount' => 0,
            'created_by' => User::factory(),
        ];
    }
}
