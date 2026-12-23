<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
            'password_confirmation' => 'secret123',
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

        $category = Category::create(['name' => 'Tools', 'slug' => 'tools']);
        $product = Product::create([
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

        $category = Category::create(['name' => 'Tools', 'slug' => 'tools']);
        $product = Product::create([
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

    public function test_admin_can_change_a_staff_password(): void
    {
        DB::table('sessions')->insert([
            'id' => 'storekeeper-phone-session',
            'user_id' => $this->storekeeper->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phone',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        config(['session.driver' => 'database']);
        $oldRememberToken = $this->storekeeper->remember_token;

        $this->actingAs($this->admin)->put(route('users.password.update', $this->storekeeper), [
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertRedirect(route('users.index'))->assertSessionHas('success');

        $this->storekeeper->refresh();
        $this->assertTrue(Hash::check('new-secret-123', $this->storekeeper->password));
        $this->assertNotSame($oldRememberToken, $this->storekeeper->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'storekeeper-phone-session']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user_password_changed', 'entity_id' => $this->storekeeper->id]);
    }

    public function test_password_change_requires_matching_confirmation(): void
    {
        $this->actingAs($this->admin)->put(route('users.password.update', $this->storekeeper), [
            'password' => 'new-secret-123',
            'password_confirmation' => 'something-else',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $this->storekeeper->refresh()->password));
    }

    public function test_profile_update_does_not_change_the_password(): void
    {
        $this->actingAs($this->admin)->put(route('users.update', $this->storekeeper), [
            'name' => 'Renamed Staff',
            'email' => $this->storekeeper->email,
            'password' => 'sneaky-new-password',
            'role' => 'storekeeper',
            'status' => 'active',
        ])->assertRedirect(route('users.index'));

        $this->storekeeper->refresh();
        $this->assertSame('Renamed Staff', $this->storekeeper->name);
        $this->assertTrue(Hash::check('password', $this->storekeeper->password));
    }

    public function test_password_fields_have_a_show_password_button(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('data-password-toggle', false);

        $this->actingAs($this->admin)->get(route('users.create'))->assertSee('data-password-toggle', false);
        $this->actingAs($this->admin)->get(route('users.edit', $this->storekeeper))
            ->assertSee('Change Password')
            ->assertSee(route('users.password.update', $this->storekeeper));
    }

    public function test_activity_log_can_be_filtered_up_to_a_date(): void
    {
        ActivityLog::create(['user_id' => $this->admin->id, 'action' => 'user_login', 'description' => 'Old login entry'])
            ->forceFill(['created_at' => now()->subDays(10)])->save();
        ActivityLog::create(['user_id' => $this->admin->id, 'action' => 'user_login', 'description' => 'Fresh login entry']);

        $this->actingAs($this->admin)->get(route('activity-logs.index', ['to_date' => now()->subDays(5)->toDateString()]))
            ->assertOk()
            ->assertSee('Old login entry')
            ->assertDontSee('Fresh login entry');
    }

    public function test_user_search_respects_the_role_filter(): void
    {
        User::factory()->create(['name' => 'Ramesh Admin', 'role' => 'admin']);
        User::factory()->create(['name' => 'Ramesh Staff', 'role' => 'storekeeper']);

        $this->actingAs($this->admin)
            ->get(route('users.index', ['search' => 'Ramesh', 'role' => 'storekeeper']))
            ->assertOk()
            ->assertSee('Ramesh Staff')
            ->assertDontSee('Ramesh Admin');
    }

    public function test_user_who_made_bills_cannot_be_deleted(): void
    {
        Bill::create([
            'bill_number' => 'INV-0001',
            'user_id' => $this->storekeeper->id,
            'bill_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('users.destroy', $this->storekeeper));

        $response->assertSessionHasErrors([
            'error' => "'{$this->storekeeper->name}' has bills or stock history, so the account cannot be deleted. Edit the user and set the status to Inactive instead.",
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->storekeeper->id]);
    }

    public function test_user_with_stock_history_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Fans', 'slug' => 'fans', 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Fan', 'sku' => 'FAN-1',
            'purchase_price' => 1, 'selling_price' => 2, 'minimum_selling_price' => 2,
            'current_stock' => 1, 'low_stock_threshold' => 0, 'status' => 'active',
        ]);
        StockHistory::create([
            'product_id' => $product->id, 'user_id' => $this->storekeeper->id,
            'previous_quantity' => 0, 'quantity_changed' => 1, 'new_quantity' => 1,
            'type' => 'Stock Added', 'reason' => 'Delivery',
        ]);

        $this->actingAs($this->admin)->delete(route('users.destroy', $this->storekeeper))
            ->assertSessionHasErrors('error');

        $this->assertDatabaseHas('users', ['id' => $this->storekeeper->id]);
    }

    public function test_user_without_bills_or_stock_history_can_be_deleted(): void
    {
        $this->actingAs($this->admin)->delete(route('users.destroy', $this->storekeeper))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $this->storekeeper->id]);
    }

    public function test_unsaved_store_details_never_show_demo_values_on_settings_or_bills(): void
    {
        // A live database is not seeded, so these settings have no rows yet.
        $this->actingAs($this->admin)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee('Shop No. 4')
            ->assertDontSee('98765 43210');

        $seller = Bill::currentSellerDetails();
        $this->assertSame('', $seller['address']);
        $this->assertSame('', $seller['phone']);
        $this->assertSame('', $seller['tagline']);
    }

    public function test_saved_store_details_reach_new_bills_after_being_read_once(): void
    {
        Bill::currentSellerDetails();

        Setting::set('store_address', 'Station Road, Gorakhpur');

        $this->assertSame('Station Road, Gorakhpur', Bill::currentSellerDetails()['address']);
    }
}
