<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_creates_a_company_and_owner_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'company_name' => 'Tayyeba Traders',
            'owner_name' => 'Syeda Tayyeba',
            'owner_email' => 'tayyeba@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'company_owner')
            ->assertJsonStructure(['company' => ['id', 'name', 'slug'], 'user', 'token']);

        $this->assertDatabaseHas('companies', ['name' => 'Tayyeba Traders']);
        $this->assertDatabaseHas('users', ['email' => 'tayyeba@example.com', 'role' => 'company_owner']);
    }

    public function test_login_requires_correct_company_slug(): void
    {
        $company = Company::factory()->create(['slug' => 'acme']);
        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'staff@acme.com',
            'password' => Hash::make('Secret123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'staff@acme.com',
            'password' => 'Secret123',
            'company_slug' => $company->slug,
        ])->assertOk()->assertJsonStructure(['user', 'token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $company = Company::factory()->create(['slug' => 'acme2']);
        User::factory()->create([
            'company_id' => $company->id,
            'email' => 'staff@acme2.com',
            'password' => Hash::make('Secret123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'staff@acme2.com',
            'password' => 'WrongPassword',
            'company_slug' => $company->slug,
        ])->assertUnprocessable();
    }

    public function test_same_email_can_exist_in_two_companies_and_login_resolves_the_right_one(): void
    {
        $companyA = Company::factory()->create(['slug' => 'company-a']);
        $companyB = Company::factory()->create(['slug' => 'company-b']);

        User::factory()->create([
            'company_id' => $companyA->id, 'email' => 'shared@example.com', 'password' => Hash::make('PassA123'),
        ]);
        User::factory()->create([
            'company_id' => $companyB->id, 'email' => 'shared@example.com', 'password' => Hash::make('PassB123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'shared@example.com', 'password' => 'PassA123', 'company_slug' => 'company-a',
        ])->assertOk();

        // Company A's password must NOT work against company B's account with the same email.
        $this->postJson('/api/auth/login', [
            'email' => 'shared@example.com', 'password' => 'PassA123', 'company_slug' => 'company-b',
        ])->assertUnprocessable();
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $company = Company::factory()->create(['slug' => 'acme3']);
        User::factory()->create([
            'company_id' => $company->id,
            'email' => 'inactive@acme3.com',
            'password' => Hash::make('Secret123'),
            'is_active' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@acme3.com', 'password' => 'Secret123', 'company_slug' => $company->slug,
        ])->assertUnprocessable();
    }

    public function test_authenticated_user_can_logout_and_token_is_revoked(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_password_reset_token_is_scoped_to_the_correct_company(): void
    {
        Notification::fake();

        $companyA = Company::factory()->create(['slug' => 'reset-a']);
        $companyB = Company::factory()->create(['slug' => 'reset-b']);

        User::factory()->create(['company_id' => $companyA->id, 'email' => 'reset@example.com']);
        User::factory()->create(['company_id' => $companyB->id, 'email' => 'reset@example.com']);

        $this->postJson('/api/auth/forgot-password', [
            'email' => 'reset@example.com', 'company_slug' => 'reset-a',
        ])->assertOk();

        $row = DB::table('password_reset_tokens')
            ->where('company_id', $companyA->id)
            ->where('email', 'reset@example.com')
            ->first();

        $this->assertNotNull($row);
        $this->assertDatabaseMissing('password_reset_tokens', ['company_id' => $companyB->id, 'email' => 'reset@example.com']);
    }
}
