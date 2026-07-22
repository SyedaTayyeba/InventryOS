<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = Company::factory()->create();
        $this->owner = User::factory()->create(['company_id' => $this->company->id, 'role' => 'company_owner']);
    }

    public function test_owner_can_create_and_list_categories(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/api/categories', ['name' => 'Electronics'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Electronics');

        $this->actingAs($this->owner)
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Electronics']);
    }

    public function test_a_category_cannot_be_set_as_its_own_parent(): void
    {
        $category = Category::factory()->create(['company_id' => $this->company->id]);

        $this->actingAs($this->owner)
            ->putJson("/api/categories/{$category->id}", ['parent_id' => $category->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('parent_id');
    }

    public function test_cannot_delete_category_that_has_products(): void
    {
        $category = Category::factory()->create(['company_id' => $this->company->id]);
        Product::factory()->create(['company_id' => $this->company->id, 'category_id' => $category->id]);

        $this->actingAs($this->owner)
            ->deleteJson("/api/categories/{$category->id}")
            ->assertUnprocessable();
    }
}
