<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\StockLevel;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $owner;
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
        $this->manager = User::factory()->create(['company_id' => $this->company->id, 'role' => 'inventory_manager']);
    }

    public function test_owner_can_create_a_warehouse(): void
    {
        $this->actingAs($this->owner)->postJson('/api/warehouses', [
            'name' => 'Main Depot', 'code' => 'WH-01',
        ])->assertCreated()->assertJsonPath('data.code', 'WH-01');
    }

    public function test_inventory_manager_cannot_create_a_warehouse(): void
    {
        $this->actingAs($this->manager)->postJson('/api/warehouses', [
            'name' => 'Main Depot', 'code' => 'WH-01',
        ])->assertForbidden();
    }

    public function test_warehouse_code_must_be_unique_per_company(): void
    {
        Warehouse::factory()->create(['company_id' => $this->company->id, 'code' => 'WH-DUP']);

        $this->actingAs($this->owner)->postJson('/api/warehouses', [
            'name' => 'Another', 'code' => 'WH-DUP',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_cannot_delete_warehouse_holding_stock(): void
    {
        $warehouse = Warehouse::factory()->create(['company_id' => $this->company->id]);
        StockLevel::create([
            'company_id' => $this->company->id, 'warehouse_id' => $warehouse->id,
            'product_id' => \App\Models\Product::factory()->create(['company_id' => $this->company->id])->id,
            'quantity' => 5,
        ]);

        $this->actingAs($this->owner)
            ->deleteJson("/api/warehouses/{$warehouse->id}")
            ->assertUnprocessable();
    }

    public function test_owner_can_assign_staff_to_a_warehouse(): void
    {
        $warehouse = Warehouse::factory()->create(['company_id' => $this->company->id]);
        $staff = User::factory()->create(['company_id' => $this->company->id, 'role' => 'warehouse_staff']);

        $this->actingAs($this->owner)
            ->putJson("/api/warehouses/{$warehouse->id}/staff", ['user_ids' => [$staff->id]])
            ->assertOk()
            ->assertJsonFragment(['name' => $staff->name]);

        $this->assertTrue($staff->fresh()->canAccessWarehouse($warehouse->id));
    }
}
