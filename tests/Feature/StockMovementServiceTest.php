<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMovementServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockMovementService $service;
    private Warehouse $warehouse;
    private Product $product;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(StockMovementService::class);

        $company = Company::factory()->create();
        $this->manager = User::factory()->create(['company_id' => $company->id, 'role' => 'inventory_manager']);
        $this->warehouse = Warehouse::factory()->create(['company_id' => $company->id]);
        $this->product = Product::factory()->create(['company_id' => $company->id, 'low_stock_threshold' => 5]);
    }

    public function test_receiving_purchase_increases_stock(): void
    {
        $movement = $this->service->receivePurchase($this->warehouse, $this->product, 50, $this->manager, null);

        $this->assertSame(50, $movement->quantity_after);
        $this->assertDatabaseHas('stock_levels', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 50,
        ]);
    }

    public function test_sale_deduction_cannot_take_stock_negative(): void
    {
        $this->service->receivePurchase($this->warehouse, $this->product, 10, $this->manager, null);

        $this->expectException(InsufficientStockException::class);

        $this->service->deductForSale($this->warehouse, $this->product, 20, $this->manager, null);

        // Stock must remain unchanged after the failed attempt (transaction rolled back).
        $this->assertDatabaseHas('stock_levels', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 10,
        ]);
    }

    public function test_transfer_moves_stock_between_warehouses_atomically(): void
    {
        $warehouseB = Warehouse::factory()->create(['company_id' => $this->warehouse->company_id]);
        $this->service->receivePurchase($this->warehouse, $this->product, 30, $this->manager, null);

        [$out, $in] = $this->service->transfer($this->warehouse, $warehouseB, $this->product, 10, $this->manager);

        $this->assertSame(-10, $out->quantity_change);
        $this->assertSame(10, $in->quantity_change);
        $this->assertDatabaseHas('stock_levels', ['warehouse_id' => $this->warehouse->id, 'quantity' => 20]);
        $this->assertDatabaseHas('stock_levels', ['warehouse_id' => $warehouseB->id, 'quantity' => 10]);
    }

    public function test_every_movement_writes_an_immutable_ledger_row(): void
    {
        $this->service->receivePurchase($this->warehouse, $this->product, 15, $this->manager, null);
        $this->service->adjust($this->warehouse, $this->product, -3, $this->manager, 'damaged in storage');

        $this->assertSame(2, StockMovement::where('product_id', $this->product->id)->count());
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjustment', 'quantity_change' => -3, 'reason' => 'damaged in storage']);
    }
}
