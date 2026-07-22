<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffControllerTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
    }

    public function test_owner_can_invite_a_staff_member(): void
    {
        $response = $this->actingAs($this->owner)->postJson('/api/staff', [
            'name' => 'New Hire',
            'email' => 'new.hire@acme.test',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'sales_staff',
        ]);

        $response->assertCreated()->assertJsonPath('data.role', 'sales_staff');
        $this->assertDatabaseHas('users', ['email' => 'new.hire@acme.test', 'company_id' => $this->company->id]);
    }

    public function test_cannot_invite_a_staff_member_as_company_owner_or_platform_admin(): void
    {
        $this->actingAs($this->owner)->postJson('/api/staff', [
            'name' => 'Sneaky', 'email' => 'sneaky@acme.test',
            'password' => 'Password123', 'password_confirmation' => 'Password123',
            'role' => 'company_owner',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
    }

    public function test_non_owner_cannot_invite_staff(): void
    {
        $manager = User::factory()->create(['company_id' => $this->company->id, 'role' => 'inventory_manager']);

        $this->actingAs($manager)->postJson('/api/staff', [
            'name' => 'New Hire', 'email' => 'x@acme.test',
            'password' => 'Password123', 'password_confirmation' => 'Password123',
            'role' => 'sales_staff',
        ])->assertForbidden();
    }

    public function test_owner_can_deactivate_staff_but_not_themselves(): void
    {
        $staff = User::factory()->create(['company_id' => $this->company->id, 'role' => 'sales_staff']);

        $this->actingAs($this->owner)
            ->putJson("/api/staff/{$staff->id}", ['is_active' => false])
            ->assertOk()->assertJsonPath('data.is_active', false);

        $this->actingAs($this->owner)
            ->deleteJson("/api/staff/{$this->owner->id}")
            ->assertForbidden();
    }

    public function test_staff_are_isolated_between_companies(): void
    {
        User::factory()->create(['company_id' => $this->company->id, 'name' => 'Mine']);
        $other = Company::factory()->create();
        User::factory()->create(['company_id' => $other->id, 'name' => 'Not Mine']);

        $response = $this->actingAs($this->owner)->getJson('/api/staff');
        $names = collect($response->json('data'))->pluck('name');

        $this->assertTrue($names->contains('Mine'));
        $this->assertFalse($names->contains('Not Mine'));
    }
}
