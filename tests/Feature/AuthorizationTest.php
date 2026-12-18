<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $storekeeper;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->storekeeper = User::factory()->create([
            'role' => 'storekeeper',
            'status' => 'active',
        ]);

        $category = Category::create([
            'name' => 'LED Bulbs',
            'slug' => 'led-bulbs',
            'status' => 'active',
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Philips LED Bulb 9W',
            'sku' => 'PHI-9W-LED',
            'brand' => 'Philips',
            'purchase_price' => 75.00,
            'selling_price' => 120.00,
            'minimum_selling_price' => 100.00,
            'current_stock' => 50,
            'low_stock_threshold' => 10,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_access_admin_screens(): void
    {
        $this->actingAs($this->admin)->get(route('products.create'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('categories.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('users.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('activity-logs.index'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('settings.index'))->assertStatus(200);
    }

    public function test_storekeeper_is_forbidden_from_admin_screens(): void
    {
        $this->actingAs($this->storekeeper)->get(route('products.create'))->assertStatus(403);
        $this->actingAs($this->storekeeper)->get(route('categories.create'))->assertStatus(403);
        $this->actingAs($this->storekeeper)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($this->storekeeper)->get(route('activity-logs.index'))->assertStatus(403);
        $this->actingAs($this->storekeeper)->get(route('settings.index'))->assertStatus(403);
    }

    public function test_storekeeper_cannot_delete_product(): void
    {
        $response = $this->actingAs($this->storekeeper)->delete(route('products.destroy', $this->product));

        $response->assertStatus(403);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'deleted_at' => null]);
    }

    public function test_storekeeper_cannot_see_purchase_price_on_product_details(): void
    {
        $response = $this->actingAs($this->storekeeper)->get(route('products.show', $this->product));

        $response->assertStatus(200);
        // Selling price and minimum price should be visible
        $response->assertSee('120.00');
        $response->assertSee('100.00');
        // Purchase price (75.00) and Owner Only Financials must NOT be visible to storekeeper
        $response->assertDontSee('Owner Only Financials');
        $response->assertDontSee('75.00');
    }

    public function test_admin_can_see_purchase_price_and_financials_on_product_details(): void
    {
        $response = $this->actingAs($this->admin)->get(route('products.show', $this->product));

        $response->assertStatus(200);
        $response->assertSee('Owner Only Financials');
        $response->assertSee('75.00');
        $response->assertSee('120.00');
        $response->assertSee('100.00');
    }
}
