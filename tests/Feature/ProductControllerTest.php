<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $salesStaff;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
        $this->salesStaff = User::factory()->create(['company_id' => $this->company->id, 'role' => 'sales_staff']);
    }

    public function test_owner_can_create_a_product(): void
    {
        $category = Category::factory()->create(['company_id' => $this->company->id]);

        $response = $this->actingAs($this->owner)->postJson('/api/products', [
            'name' => 'Wireless Mouse',
            'sku' => 'WM-001',
            'barcode' => '1234567890123',
            'category_id' => $category->id,
            'unit' => 'pcs',
            'cost_price' => 10,
            'selling_price' => 18,
            'low_stock_threshold' => 5,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.sku', 'WM-001')
            ->assertJsonPath('data.category.name', $category->name);

        $this->assertDatabaseHas('products', ['sku' => 'WM-001', 'company_id' => $this->company->id]);
    }

    public function test_sales_staff_cannot_create_a_product(): void
    {
        $this->actingAs($this->salesStaff)->postJson('/api/products', [
            'name' => 'Wireless Mouse',
            'sku' => 'WM-002',
            'unit' => 'pcs',
            'cost_price' => 10,
            'selling_price' => 18,
            'low_stock_threshold' => 5,
        ])->assertForbidden();
    }

    public function test_selling_price_cannot_be_below_cost_price(): void
    {
        $this->actingAs($this->owner)->postJson('/api/products', [
            'name' => 'Underpriced Item',
            'sku' => 'UP-001',
            'unit' => 'pcs',
            'cost_price' => 20,
            'selling_price' => 15,
            'low_stock_threshold' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors('selling_price');
    }

    public function test_sku_must_be_unique_per_company_but_not_globally(): void
    {
        Product::factory()->create(['company_id' => $this->company->id, 'sku' => 'DUP-001']);

        // Same SKU, different company — allowed.
        $otherCompany = Company::factory()->create();
        $otherOwner = User::factory()->create(['company_id' => $otherCompany->id, 'role' => 'company_owner']);

        $this->actingAs($otherOwner)->postJson('/api/products', [
            'name' => 'Different Company Product',
            'sku' => 'DUP-001',
            'unit' => 'pcs',
            'cost_price' => 5,
            'selling_price' => 9,
            'low_stock_threshold' => 5,
        ])->assertCreated();

        // Same SKU, same company — rejected.
        $this->actingAs($this->owner)->postJson('/api/products', [
            'name' => 'Same Company Duplicate',
            'sku' => 'DUP-001',
            'unit' => 'pcs',
            'cost_price' => 5,
            'selling_price' => 9,
            'low_stock_threshold' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors('sku');
    }

    public function test_products_are_isolated_between_companies(): void
    {
        $mine = Product::factory()->create(['company_id' => $this->company->id, 'name' => 'Mine']);
        $otherCompany = Company::factory()->create();
        Product::factory()->create(['company_id' => $otherCompany->id, 'name' => 'Not Mine']);

        $response = $this->actingAs($this->owner)->getJson('/api/products');

        $response->assertOk();
        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('Mine'));
        $this->assertFalse($names->contains('Not Mine'));
    }

    public function test_search_finds_product_by_sku_prefix(): void
    {
        Product::factory()->create(['company_id' => $this->company->id, 'sku' => 'ABC-100', 'name' => 'Foo']);
        Product::factory()->create(['company_id' => $this->company->id, 'sku' => 'XYZ-200', 'name' => 'Bar']);

        $response = $this->actingAs($this->owner)->getJson('/api/products?q=ABC');

        $response->assertOk();
        $skus = collect($response->json('data'))->pluck('sku');
        $this->assertTrue($skus->contains('ABC-100'));
        $this->assertFalse($skus->contains('XYZ-200'));
    }

    public function test_barcode_lookup_returns_matching_product(): void
    {
        Product::factory()->create(['company_id' => $this->company->id, 'barcode' => '9999999999999']);

        $this->actingAs($this->owner)
            ->getJson('/api/products/barcode/9999999999999')
            ->assertOk()
            ->assertJsonPath('data.barcode', '9999999999999');
    }

    public function test_barcode_lookup_returns_404_when_not_found(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/products/barcode/0000000000000')
            ->assertNotFound();
    }

    public function test_cannot_delete_product_with_stock_on_hand(): void
    {
        $product = Product::factory()->create(['company_id' => $this->company->id]);
        $warehouse = \App\Models\Warehouse::factory()->create(['company_id' => $this->company->id]);
        app(\App\Services\StockMovementService::class)->receivePurchase($warehouse, $product, 5, $this->owner, null);

        $this->actingAs($this->owner)
            ->deleteJson("/api/products/{$product->id}")
            ->assertUnprocessable();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }
}
