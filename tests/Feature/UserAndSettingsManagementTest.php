<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAndSettingsManagementTest extends TestCase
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

    public function test_admin_can_create_new_storekeeper(): void
    {
        $response = $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Suresh Staff',
            'email' => 'suresh@store.com',
            'phone' => '9812345678',
            'password' => 'secret123',
            'role' => 'storekeeper',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'suresh@store.com',
            'role' => 'storekeeper',
        ]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('users.destroy', $this->admin));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $response = $this->actingAs($this->admin)->put(route('users.update', $this->admin), [
            'name' => 'Admin Updated',
            'email' => $this->admin->email,
            'role' => 'admin',
            'status' => 'inactive', // forbidden
        ]);

        $response->assertSessionHasErrors('error');
        $this->admin->refresh();
        $this->assertEquals('active', $this->admin->status);
    }

    public function test_admin_can_update_settings(): void
    {
        $response = $this->actingAs($this->admin)->put(route('settings.update'), [
            'store_name' => 'Niraj Aqua Electric Wholesale',
            'store_tagline' => 'Best electrical prices in town',
            'store_phone' => '+91 99999 88888',
            'currency_symbol' => '₹',
            'default_low_stock_threshold' => 8,
            'allow_storekeeper_adjust_stock' => '1',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals('Niraj Aqua Electric Wholesale', Setting::get('store_name'));
        $this->assertEquals('8', Setting::get('default_low_stock_threshold'));
    }

    public function test_storekeeper_can_adjust_stock_only_when_allowed(): void
    {
        Setting::set('allow_storekeeper_adjust_stock', '1');

        $category = \App\Models\Category::create(['name' => 'Tools', 'slug' => 'tools']);
        $product = \App\Models\Product::create([
            'category_id' => $category->id,
            'name' => 'Tester',
            'sku' => 'TST-01',
            'purchase_price' => 20,
            'selling_price' => 40,
            'minimum_selling_price' => 35,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        // When allowed:
        $response = $this->actingAs($this->storekeeper)->post(route('inventory.stock.adjust'), [
            'product_id' => $product->id,
            'type' => 'Stock Added',
            'quantity' => 5,
            'reason' => 'Storekeeper logged arrival',
        ]);
        $response->assertSessionHas('success');
        $product->refresh();
        $this->assertEquals(15, $product->current_stock);

        // When disabled:
        Setting::set('allow_storekeeper_adjust_stock', '0');
        $response = $this->actingAs($this->storekeeper)->post(route('inventory.stock.adjust'), [
            'product_id' => $product->id,
            'type' => 'Stock Added',
            'quantity' => 2,
            'reason' => 'Should fail',
        ]);
        $response->assertStatus(403);
    }

    public function test_stock_form_is_hidden_from_storekeeper_when_adjustments_are_disabled(): void
    {
        Setting::set('allow_storekeeper_adjust_stock', '0');

        $category = \App\Models\Category::create(['name' => 'Tools', 'slug' => 'tools']);
        $product = \App\Models\Product::create([
            'category_id' => $category->id,
            'name' => 'Tester',
            'sku' => 'TST-02',
            'purchase_price' => 20,
            'selling_price' => 40,
            'minimum_selling_price' => 35,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $this->actingAs($this->storekeeper)->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('Save Stock Change');

        $this->actingAs($this->admin)->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Save Stock Change');
    }
}

