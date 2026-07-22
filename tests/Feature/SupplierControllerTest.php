<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierControllerTest extends TestCase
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

    public function test_owner_can_create_supplier(): void
    {
        $this->actingAs($this->owner)->postJson('/api/suppliers', [
            'name' => 'Acme Supplies',
            'email' => 'contact@acme.test',
        ])->assertCreated()->assertJsonPath('data.name', 'Acme Supplies');
    }

    public function test_sales_staff_cannot_create_supplier(): void
    {
        $this->actingAs($this->salesStaff)->postJson('/api/suppliers', [
            'name' => 'Acme Supplies',
        ])->assertForbidden();
    }

    public function test_supplier_email_unique_per_company_not_globally(): void
    {
        Supplier::factory()->create(['company_id' => $this->company->id, 'email' => 'dup@test.com']);

        $this->actingAs($this->owner)->postJson('/api/suppliers', [
            'name' => 'Another Supplier',
            'email' => 'dup@test.com',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_cannot_delete_supplier_with_purchase_orders(): void
    {
        $supplier = Supplier::factory()->create(['company_id' => $this->company->id]);
        PurchaseOrder::factory()->create(['company_id' => $this->company->id, 'supplier_id' => $supplier->id]);

        $this->actingAs($this->owner)
            ->deleteJson("/api/suppliers/{$supplier->id}")
            ->assertUnprocessable();
    }

    public function test_suppliers_are_isolated_between_companies(): void
    {
        Supplier::factory()->create(['company_id' => $this->company->id, 'name' => 'Mine']);
        $other = Company::factory()->create();
        Supplier::factory()->create(['company_id' => $other->id, 'name' => 'Not Mine']);

        $response = $this->actingAs($this->owner)->getJson('/api/suppliers');
        $names = collect($response->json('data'))->pluck('name');

        $this->assertTrue($names->contains('Mine'));
        $this->assertFalse($names->contains('Not Mine'));
    }
}
