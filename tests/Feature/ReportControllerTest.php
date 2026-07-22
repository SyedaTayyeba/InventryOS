<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrderService;
use App\Services\PurchaseOrderService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $owner;
    private User $salesStaff;
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
        $this->salesStaff = User::factory()->create(['company_id' => $this->company->id, 'role' => 'sales_staff']);
        $this->warehouse = Warehouse::factory()->create(['company_id' => $this->company->id]);
    }

    public function test_sales_staff_cannot_view_reports(): void
    {
        $this->actingAs($this->salesStaff)
            ->getJson('/api/reports/inventory-valuation')
            ->assertForbidden();
    }

    public function test_inventory_valuation_reflects_cost_price_times_quantity(): void
    {
        $product = Product::factory()->create(['company_id' => $this->company->id, 'cost_price' => 10]);
        app(StockMovementService::class)->receivePurchase($this->warehouse, $product, 20, $this->owner, null);

        $response = $this->actingAs($this->owner)->getJson('/api/reports/inventory-valuation')->assertOk();

        $this->assertEquals(200.0, $response->json('data.grand_total_value')); // 20 units * $10
        $this->assertEquals(20, $response->json('data.grand_total_units'));
    }

    public function test_low_stock_report_only_lists_products_at_or_below_threshold(): void
    {
        $low = Product::factory()->create(['company_id' => $this->company->id, 'low_stock_threshold' => 10, 'name' => 'Low']);
        $healthy = Product::factory()->create(['company_id' => $this->company->id, 'low_stock_threshold' => 10, 'name' => 'Healthy']);

        app(StockMovementService::class)->receivePurchase($this->warehouse, $low, 5, $this->owner, null);
        app(StockMovementService::class)->receivePurchase($this->warehouse, $healthy, 50, $this->owner, null);

        $response = $this->actingAs($this->owner)->getJson('/api/reports/low-stock')->assertOk();

        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Low'));
        $this->assertFalse($names->contains('Healthy'));
    }

    public function test_purchase_trends_only_counts_received_purchase_orders(): void
    {
        $supplier = Supplier::factory()->create(['company_id' => $this->company->id]);
        $product = Product::factory()->create(['company_id' => $this->company->id]);
        $poService = app(PurchaseOrderService::class);

        // Fully received PO — should count.
        $received = $poService->create($this->warehouse, $supplier->id, $this->owner, [
            ['product_id' => $product->id, 'quantity_ordered' => 10, 'unit_cost' => 5],
        ]);
        $poService->submit($received, $this->owner);
        $poService->approve($received, $this->owner);
        $item = $received->items()->first();
        $poService->receive($received, [$item->id => 10], $this->owner);

        // Still-draft PO — should NOT count.
        $poService->create($this->warehouse, $supplier->id, $this->owner, [
            ['product_id' => $product->id, 'quantity_ordered' => 100, 'unit_cost' => 5],
        ]);

        $response = $this->actingAs($this->owner)->getJson('/api/reports/purchase-trends')->assertOk();

        $this->assertEquals(50.0, $response->json('data.total_spend')); // only the received PO: 10 * $5
    }

    public function test_sales_summary_only_counts_completed_orders(): void
    {
        $product = Product::factory()->create(['company_id' => $this->company->id]);
        app(StockMovementService::class)->receivePurchase($this->warehouse, $product, 100, $this->owner, null);
        $orderService = app(OrderService::class);

        // Completed order — should count.
        $completed = $orderService->create($this->warehouse, $this->salesStaff, [
            ['product_id' => $product->id, 'quantity' => 4, 'unit_price' => 25],
        ], ['name' => 'Buyer One']);
        $orderService->process($completed, $this->salesStaff);
        $orderService->complete($completed, $this->owner);

        // Still-pending order — should NOT count.
        $orderService->create($this->warehouse, $this->salesStaff, [
            ['product_id' => $product->id, 'quantity' => 999, 'unit_price' => 25],
        ], ['name' => 'Buyer Two']);

        $response = $this->actingAs($this->owner)->getJson('/api/reports/sales-summary')->assertOk();

        $this->assertEquals(100.0, $response->json('data.total_revenue')); // only completed: 4 * $25
        $this->assertEquals(4, $response->json('data.top_products.0.units_sold'));
    }

    public function test_reports_are_isolated_between_companies(): void
    {
        $product = Product::factory()->create(['company_id' => $this->company->id, 'cost_price' => 10]);
        app(StockMovementService::class)->receivePurchase($this->warehouse, $product, 20, $this->owner, null);

        $otherCompany = Company::factory()->create();
        $otherOwner = User::factory()->create(['company_id' => $otherCompany->id, 'role' => 'company_owner']);
        $otherWarehouse = Warehouse::factory()->create(['company_id' => $otherCompany->id]);
        $otherProduct = Product::factory()->create(['company_id' => $otherCompany->id, 'cost_price' => 1000]);
        app(StockMovementService::class)->receivePurchase($otherWarehouse, $otherProduct, 1, $otherOwner, null);

        $response = $this->actingAs($this->owner)->getJson('/api/reports/inventory-valuation')->assertOk();

        // Must reflect only my company's stock ($200), never the other company's ($1000).
        $this->assertEquals(200.0, $response->json('data.grand_total_value'));
    }
}
