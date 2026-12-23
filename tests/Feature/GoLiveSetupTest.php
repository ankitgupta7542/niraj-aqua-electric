<?php

namespace Tests\Feature;

use App\Console\Commands\LoadDemoData;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GoLiveSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_admin_command_creates_an_active_admin(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Niraj Gupta',
            '--email' => 'owner@shop.test',
            '--password' => 'strong-pass-1',
        ])->expectsOutput('Admin account created for owner@shop.test.')->assertSuccessful();

        $admin = User::where('email', 'owner@shop.test')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isActive());
        $this->assertTrue(Hash::check('strong-pass-1', $admin->password));
    }

    public function test_create_admin_command_rejects_a_short_password(): void
    {
        $this->artisan('app:create-admin', [
            '--name' => 'Niraj Gupta',
            '--email' => 'owner@shop.test',
            '--password' => 'short',
        ])->expectsOutput('The password field must be at least 8 characters.')->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'owner@shop.test']);
    }

    public function test_create_admin_command_rejects_an_email_already_in_use(): void
    {
        User::factory()->create(['email' => 'owner@shop.test', 'role' => 'storekeeper']);

        $this->artisan('app:create-admin', [
            '--name' => 'Niraj Gupta',
            '--email' => 'owner@shop.test',
            '--password' => 'strong-pass-1',
        ])->assertFailed();

        $this->assertSame(1, User::where('email', 'owner@shop.test')->count());
    }

    public function test_create_admin_if_none_does_nothing_when_an_admin_exists(): void
    {
        User::factory()->create(['role' => 'admin']);

        $this->artisan('app:create-admin', [
            '--if-none' => true,
            '--name' => 'Second Owner',
            '--email' => 'second@shop.test',
            '--password' => 'strong-pass-1',
        ])->expectsOutput('An admin account already exists. Nothing to do.')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'second@shop.test']);
    }

    public function test_load_demo_data_fills_an_empty_shop_without_users_or_store_settings(): void
    {
        $this->artisan('app:load-demo-data')->assertSuccessful();

        $this->assertGreaterThan(0, Category::count());
        $this->assertGreaterThan(0, Product::count());
        $this->assertSame(Product::count(), StockHistory::where('reason', 'Initial inventory opening stock')->count());
        $this->assertSame(0, User::count());
        $this->assertNull(Setting::get('store_address'));
        $this->assertSame('1', Setting::get(LoadDemoData::LOADED_FLAG));
    }

    public function test_load_demo_data_never_returns_after_the_owner_removed_it(): void
    {
        $this->artisan('app:load-demo-data')->assertSuccessful();
        Product::query()->forceDelete();

        $this->artisan('app:load-demo-data')
            ->expectsOutput('Demo data was loaded before. Nothing to do.')
            ->assertSuccessful();

        $this->assertSame(0, Product::withTrashed()->count());
    }

    public function test_load_demo_data_skips_a_shop_that_already_has_products(): void
    {
        $category = Category::create(['name' => 'Real', 'slug' => 'real', 'status' => 'active']);
        Product::create([
            'category_id' => $category->id, 'name' => 'Real product', 'sku' => 'REAL-1',
            'purchase_price' => 1, 'selling_price' => 2, 'minimum_selling_price' => 2,
            'current_stock' => 1, 'low_stock_threshold' => 0, 'status' => 'active',
        ]);

        $this->artisan('app:load-demo-data')
            ->expectsOutput('Products already exist. Demo data is only loaded into an empty shop.')
            ->assertSuccessful();

        $this->assertSame(1, Product::count());
    }

    private function shopWithDemoDataAndABill(): User
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => Hash::make('owner-pass-1')]);
        $this->artisan('app:load-demo-data')->assertSuccessful();
        Setting::set('store_address', 'Station Road');
        Bill::create(['bill_number' => 'INV-0001', 'user_id' => $admin->id, 'bill_date' => now()->toDateString(), 'status' => 'active']);

        return $admin;
    }

    public function test_admin_can_remove_all_demo_data_and_keeps_users_and_settings(): void
    {
        $admin = $this->shopWithDemoDataAndABill();
        $storekeeper = User::factory()->create(['role' => 'storekeeper', 'status' => 'active']);

        $response = $this->actingAs($admin)->post(route('settings.inventory.clear'), [
            'current_password' => 'owner-pass-1',
            'confirmation' => 'DELETE',
        ]);

        $response->assertRedirect(route('settings.index'))->assertSessionHas('success');
        $this->assertSame(0, Product::withTrashed()->count());
        $this->assertSame(0, Category::withTrashed()->count());
        $this->assertSame(0, Bill::count());
        $this->assertSame(0, StockHistory::count());
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $storekeeper->id]);
        $this->assertSame('Station Road', Setting::get('store_address'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'inventory_cleared', 'user_id' => $admin->id]);
    }

    public function test_remove_demo_data_needs_the_admin_password(): void
    {
        $admin = $this->shopWithDemoDataAndABill();

        $this->actingAs($admin)->post(route('settings.inventory.clear'), [
            'current_password' => 'wrong-password',
            'confirmation' => 'DELETE',
        ])->assertSessionHasErrors(['current_password' => 'Your password is not correct.']);

        $this->assertGreaterThan(0, Product::count());
        $this->assertSame(1, Bill::count());
    }

    public function test_remove_demo_data_needs_delete_typed_exactly(): void
    {
        $admin = $this->shopWithDemoDataAndABill();

        $this->actingAs($admin)->post(route('settings.inventory.clear'), [
            'current_password' => 'owner-pass-1',
            'confirmation' => 'delete',
        ])->assertSessionHasErrors(['confirmation' => 'Type DELETE in capital letters to confirm.']);

        $this->assertGreaterThan(0, Product::count());
    }

    public function test_storekeeper_cannot_remove_demo_data(): void
    {
        $this->shopWithDemoDataAndABill();
        $storekeeper = User::factory()->create(['role' => 'storekeeper', 'status' => 'active', 'password' => Hash::make('staff-pass-1')]);

        $this->actingAs($storekeeper)->post(route('settings.inventory.clear'), [
            'current_password' => 'staff-pass-1',
            'confirmation' => 'DELETE',
        ])->assertForbidden();

        $this->assertGreaterThan(0, Product::count());
        $this->assertDatabaseMissing('activity_logs', ['action' => 'inventory_cleared']);
    }

    public function test_guest_is_sent_to_login_when_removing_demo_data(): void
    {
        $this->post(route('settings.inventory.clear'), ['confirmation' => 'DELETE'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('activity_logs', ['action' => 'inventory_cleared']);
        $this->assertSame(0, ActivityLog::count());
    }
}
