<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $salesStaff;
    private User $owner;
    private Warehouse $warehouse;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
        $this->salesStaff = User::factory()->create(['company_id' => $this->company->id, 'role' => 'sales_staff']);
        $this->warehouse = Warehouse::factory()->create(['company_id' => $this->company->id]);
        $this->product = Product::factory()->create(['company_id' => $this->company->id]);

        // Stock the warehouse so orders have something real to deduct from.
        app(StockMovementService::class)->receivePurchase($this->warehouse, $this->product, 50, $this->owner, null);
    }

    private function createOrder(int $qty = 5, float $price = 20): Order
    {
        $response = $this->actingAs($this->salesStaff)->postJson('/api/orders', [
            'warehouse_id' => $this->warehouse->id,
            'customer' => ['name' => 'Jane Buyer', 'email' => 'jane@example.com'],
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => $qty, 'unit_price' => $price],
            ],
        ]);

        $response->assertCreated();

        return Order::find($response->json('data.id'));
    }

    public function test_sales_staff_can_create_a_pending_order_without_touching_stock(): void
    {
        $order = $this->createOrder(qty: 5, price: 20);

        $this->assertSame('pending', $order->status);
        $this->assertDatabaseHas('stock_levels', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 50, // unchanged — pending orders don't reserve/deduct
        ]);
    }

    public function test_processing_an_order_deducts_stock(): void
    {
        $order = $this->createOrder(qty: 10, price: 20);

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/process")
            ->assertOk()->assertJsonPath('data.status', 'processing');

        $this->assertDatabaseHas('stock_levels', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 40,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'type' => 'sale_deduction',
            'quantity_change' => -10,
            'reference_type' => Order::class,
            'reference_id' => $order->id,
        ]);
    }

    public function test_cannot_process_an_order_that_would_oversell_stock(): void
    {
        $order = $this->createOrder(qty: 999, price: 20);

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/process")
            ->assertUnprocessable();

        // Stock must be untouched after the failed attempt.
        $this->assertDatabaseHas('stock_levels', ['product_id' => $this->product->id, 'quantity' => 50]);
    }

    public function test_cancelling_a_processing_order_restocks_the_items(): void
    {
        $order = $this->createOrder(qty: 10, price: 20);

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/process")->assertOk();

        $this->assertDatabaseHas('stock_levels', ['product_id' => $this->product->id, 'quantity' => 40]);

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/cancel", [
            'reason' => 'Customer changed their mind',
        ])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('stock_levels', ['product_id' => $this->product->id, 'quantity' => 50]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'return', 'quantity_change' => 10]);
    }

    public function test_cancelling_a_pending_order_does_not_touch_stock(): void
    {
        $order = $this->createOrder(qty: 10, price: 20);

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/cancel")
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('stock_levels', ['product_id' => $this->product->id, 'quantity' => 50]);
    }

    public function test_completed_order_cannot_be_cancelled(): void
    {
        $order = $this->createOrder(qty: 5, price: 20);

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/process")->assertOk();

        $this->actingAs($this->owner)->postJson("/api/orders/{$order->id}/complete")
            ->assertOk()->assertJsonPath('data.status', 'completed');

        $this->actingAs($this->salesStaff)->postJson("/api/orders/{$order->id}/cancel")
            ->assertUnprocessable();
    }

    public function test_cannot_complete_a_pending_order_before_processing(): void
    {
        $order = $this->createOrder();

        $this->actingAs($this->owner)->postJson("/api/orders/{$order->id}/complete")
            ->assertUnprocessable();
    }

    public function test_orders_are_isolated_between_companies(): void
    {
        $mine = $this->createOrder();

        $otherCompany = Company::factory()->create();
        $otherOwner = User::factory()->create(['company_id' => $otherCompany->id, 'role' => 'company_owner']);
        $otherWarehouse = Warehouse::factory()->create(['company_id' => $otherCompany->id]);
        $otherProduct = Product::factory()->create(['company_id' => $otherCompany->id]);

        $this->actingAs($otherOwner)->postJson('/api/orders', [
            'warehouse_id' => $otherWarehouse->id,
            'customer' => ['name' => 'Other Customer'],
            'items' => [['product_id' => $otherProduct->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertCreated();

        $response = $this->actingAs($this->salesStaff)->getJson('/api/orders');
        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertCount(1, $ids);
    }
}
