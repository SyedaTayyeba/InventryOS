<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $owner;
    private User $warehouseStaff;
    private Warehouse $warehouse;
    private Supplier $supplier;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
        $this->warehouseStaff = User::factory()->create(['company_id' => $this->company->id, 'role' => 'warehouse_staff']);
        $this->warehouse = Warehouse::factory()->create(['company_id' => $this->company->id]);
        $this->supplier = Supplier::factory()->create(['company_id' => $this->company->id]);
        $this->product = Product::factory()->create(['company_id' => $this->company->id]);
    }

    private function createDraftPO(int $qty = 20, float $unitCost = 10): PurchaseOrder
    {
        $response = $this->actingAs($this->owner)->postJson('/api/purchase-orders', [
            'warehouse_id' => $this->warehouse->id,
            'supplier_id' => $this->supplier->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity_ordered' => $qty, 'unit_cost' => $unitCost],
            ],
        ]);

        $response->assertCreated();

        return PurchaseOrder::find($response->json('data.id'));
    }

    public function test_owner_can_create_a_draft_purchase_order_with_correct_total(): void
    {
        $response = $this->actingAs($this->owner)->postJson('/api/purchase-orders', [
            'warehouse_id' => $this->warehouse->id,
            'supplier_id' => $this->supplier->id,
            'items' => [
                ['product_id' => $this->product->id, 'quantity_ordered' => 10, 'unit_cost' => 25],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.total_amount', 250.0);
    }

    public function test_cannot_receive_a_draft_purchase_order(): void
    {
        $po = $this->createDraftPO();
        $item = $po->items()->first();

        $this->actingAs($this->warehouseStaff)->postJson("/api/purchase-orders/{$po->id}/receive", [
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 20]],
        ])->assertUnprocessable();
    }

    public function test_full_lifecycle_receiving_increases_stock(): void
    {
        $po = $this->createDraftPO(qty: 20, unitCost: 10);
        $item = $po->items()->first();

        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/submit")
            ->assertOk()->assertJsonPath('data.status', 'pending');

        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');

        // Warehouse staff can perform the physical receiving step.
        $this->actingAs($this->warehouseStaff)->postJson("/api/purchase-orders/{$po->id}/receive", [
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 20]],
        ])->assertOk()->assertJsonPath('data.status', 'received');

        $this->assertDatabaseHas('stock_levels', [
            'warehouse_id' => $this->warehouse->id,
            'product_id' => $this->product->id,
            'quantity' => 20,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'type' => 'purchase_received',
            'quantity_change' => 20,
            'reference_type' => PurchaseOrder::class,
            'reference_id' => $po->id,
        ]);
    }

    public function test_partial_receiving_keeps_po_approved_until_fully_received(): void
    {
        $po = $this->createDraftPO(qty: 20, unitCost: 10);
        $item = $po->items()->first();

        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/submit");
        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/approve");

        $this->actingAs($this->warehouseStaff)->postJson("/api/purchase-orders/{$po->id}/receive", [
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 12]],
        ])->assertOk()->assertJsonPath('data.status', 'approved'); // still not fully received

        $this->assertDatabaseHas('stock_levels', ['product_id' => $this->product->id, 'quantity' => 12]);

        $this->actingAs($this->warehouseStaff)->postJson("/api/purchase-orders/{$po->id}/receive", [
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 8]],
        ])->assertOk()->assertJsonPath('data.status', 'received');

        $this->assertDatabaseHas('stock_levels', ['product_id' => $this->product->id, 'quantity' => 20]);
    }

    public function test_cannot_receive_more_than_ordered(): void
    {
        $po = $this->createDraftPO(qty: 10, unitCost: 10);
        $item = $po->items()->first();

        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/submit");
        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/approve");

        $this->actingAs($this->warehouseStaff)->postJson("/api/purchase-orders/{$po->id}/receive", [
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 999]],
        ])->assertUnprocessable();
    }

    public function test_cannot_skip_straight_from_draft_to_approved(): void
    {
        $po = $this->createDraftPO();

        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/approve")
            ->assertUnprocessable();
    }

    public function test_cancelled_purchase_order_cannot_be_received(): void
    {
        $po = $this->createDraftPO();
        $item = $po->items()->first();

        $this->actingAs($this->owner)->postJson("/api/purchase-orders/{$po->id}/cancel")
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->actingAs($this->warehouseStaff)->postJson("/api/purchase-orders/{$po->id}/receive", [
            'items' => [['purchase_order_item_id' => $item->id, 'quantity' => 1]],
        ])->assertUnprocessable();
    }

    public function test_purchase_orders_are_isolated_between_companies(): void
    {
        $mine = $this->createDraftPO();

        $otherCompany = Company::factory()->create();
        $otherOwner = User::factory()->create(['company_id' => $otherCompany->id, 'role' => 'company_owner']);
        $otherWarehouse = Warehouse::factory()->create(['company_id' => $otherCompany->id]);
        $otherSupplier = Supplier::factory()->create(['company_id' => $otherCompany->id]);
        $otherProduct = Product::factory()->create(['company_id' => $otherCompany->id]);

        $this->actingAs($otherOwner)->postJson('/api/purchase-orders', [
            'warehouse_id' => $otherWarehouse->id,
            'supplier_id' => $otherSupplier->id,
            'items' => [['product_id' => $otherProduct->id, 'quantity_ordered' => 5, 'unit_cost' => 1]],
        ])->assertCreated();

        $response = $this->actingAs($this->owner)->getJson('/api/purchase-orders');
        $ids = collect($response->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertCount(1, $ids); // never sees the other company's PO
    }
}
