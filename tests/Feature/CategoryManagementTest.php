<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $storekeeper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->storekeeper = User::factory()->create(['role' => 'storekeeper', 'status' => 'active']);
    }

    public function test_admin_can_create_category(): void
    {
        $response = $this->actingAs($this->admin)->post(route('categories.store'), [
            'name' => 'Submersible Pumps',
            'description' => 'Domestic and agricultural water pumps.',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', [
            'name' => 'Submersible Pumps',
            'slug' => 'submersible-pumps',
        ]);
    }

    public function test_category_name_must_be_unique(): void
    {
        Category::create(['name' => 'Fans', 'slug' => 'fans', 'status' => 'active']);

        $response = $this->actingAs($this->admin)->post(route('categories.store'), [
            'name' => 'Fans',
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_cannot_delete_category_with_existing_products(): void
    {
        $category = Category::create(['name' => 'Fans', 'slug' => 'fans', 'status' => 'active']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Ceiling Fan 1200mm',
            'sku' => 'FAN-001',
            'purchase_price' => 1000,
            'selling_price' => 1500,
            'minimum_selling_price' => 1400,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('categories.destroy', $category));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'deleted_at' => null]);
    }

    public function test_can_delete_empty_category(): void
    {
        $category = Category::create(['name' => 'Empty Category', 'slug' => 'empty-category', 'status' => 'active']);

        $response = $this->actingAs($this->admin)->delete(route('categories.destroy', $category));

        $response->assertRedirect(route('categories.index'));
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_deleted_category_name_can_be_reused(): void
    {
        $category = Category::create(['name' => 'Inverters', 'slug' => 'inverters', 'status' => 'active']);
        $this->actingAs($this->admin)->delete(route('categories.destroy', $category));

        $response = $this->actingAs($this->admin)->post(route('categories.store'), [
            'name' => 'Inverters',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Inverters', 'slug' => 'inverters', 'deleted_at' => null]);
    }

    public function test_names_with_the_same_slug_get_distinct_slugs(): void
    {
        Category::create(['name' => 'LED Bulbs', 'status' => 'active']);

        $response = $this->actingAs($this->admin)->post(route('categories.store'), [
            'name' => 'LED-Bulbs',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'LED-Bulbs', 'slug' => 'led-bulbs-2']);
    }

    public function test_category_detail_url_has_no_get_page(): void
    {
        $category = Category::create(['name' => 'Fans', 'status' => 'active']);

        $this->actingAs($this->admin)->get("/categories/{$category->id}")->assertMethodNotAllowed();
    }
}
