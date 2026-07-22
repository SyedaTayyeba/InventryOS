<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_create_a_warehouse_beyond_the_plan_limit(): void
    {
        $plan = SubscriptionPlan::factory()->create(['max_warehouses' => 1]);
        $company = Company::factory()->create(['subscription_plan_id' => $plan->id]);
        $owner = User::factory()->create(['company_id' => $company->id, 'role' => 'company_owner']);

        Warehouse::factory()->create(['company_id' => $company->id]); // fills the one slot

        $this->actingAs($owner)->postJson('/api/warehouses', [
            'name' => 'Second Warehouse', 'code' => 'WH-02',
        ])->assertForbidden()->assertJsonPath('error', 'subscription_limit_reached');
    }

    public function test_a_plan_with_room_left_allows_creation(): void
    {
        $plan = SubscriptionPlan::factory()->create(['max_warehouses' => 2]);
        $company = Company::factory()->create(['subscription_plan_id' => $plan->id]);
        $owner = User::factory()->create(['company_id' => $company->id, 'role' => 'company_owner']);

        Warehouse::factory()->create(['company_id' => $company->id]);

        $this->actingAs($owner)->postJson('/api/warehouses', [
            'name' => 'Second Warehouse', 'code' => 'WH-02',
        ])->assertCreated();
    }

    public function test_company_with_no_plan_assigned_has_no_limit(): void
    {
        $company = Company::factory()->create(['subscription_plan_id' => null]);
        $owner = User::factory()->create(['company_id' => $company->id, 'role' => 'company_owner']);

        for ($i = 0; $i < 5; $i++) {
            Warehouse::factory()->create(['company_id' => $company->id]);
        }

        $this->actingAs($owner)->postJson('/api/warehouses', [
            'name' => 'Sixth Warehouse', 'code' => 'WH-06',
        ])->assertCreated();
    }
}
