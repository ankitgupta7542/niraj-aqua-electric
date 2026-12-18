<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $storekeeper;

    private Category $category;

    private Product $product;

    private Bill $bill;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->storekeeper = User::factory()->create(['role' => 'storekeeper', 'status' => 'active']);

        $this->category = Category::create([
            'name' => 'Switches',
            'slug' => 'switches',
            'status' => 'active',
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Anchor Roma Switch',
            'sku' => 'ANC-ROMA-6A',
            'purchase_price' => 4321.98,
            'selling_price' => 5500.00,
            'minimum_selling_price' => 5000.00,
            'current_stock' => 1,
            'low_stock_threshold' => 0,
            'status' => 'active',
        ]);

        $this->bill = Bill::create([
            'bill_number' => 'INV-TEST-1',
            'user_id' => $this->admin->id,
            'bill_date' => now()->toDateString(),
            'grand_total' => 5500,
            'seller_details' => Bill::currentSellerDetails(),
            'options' => [],
            'status' => 'active',
        ]);
    }

    public function test_guest_is_redirected_to_login_from_every_protected_route(): void
    {
        foreach ($this->protectedRoutes() as [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('login'));
        }

        $this->assertDatabaseCount('products', 1);
    }

    public function test_storekeeper_is_forbidden_from_every_admin_route(): void
    {
        foreach ($this->adminRoutes() as [$method, $url]) {
            $response = $this->actingAs($this->storekeeper)->call($method, $url, [
                'name' => 'Hacked',
                'role' => 'admin',
                'status' => 'active',
            ]);

            $this->assertSame(403, $response->status(), "{$method} {$url} should be forbidden for a storekeeper.");
        }

        $this->assertSame('Anchor Roma Switch', $this->product->refresh()->name);
        $this->assertSame('Switches', $this->category->refresh()->name);
        $this->assertSame('storekeeper', $this->storekeeper->refresh()->role);
        $this->assertFalse($this->bill->refresh()->isCancelled());
        $this->assertDatabaseCount('users', 2);
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $this->storekeeper->update(['status' => 'inactive']);

        $this->actingAs($this->storekeeper)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_purchase_price_never_reaches_storekeeper_pages(): void
    {
        $staffPages = [
            route('dashboard'),
            route('products.index'),
            route('products.show', $this->product),
            route('inventory.stock'),
            route('inventory.history'),
            route('categories.index'),
            route('bills.create'),
            route('bills.index'),
            route('bills.show', $this->bill),
        ];

        foreach ($staffPages as $url) {
            $this->actingAs($this->storekeeper)
                ->get($url)
                ->assertOk()
                ->assertDontSee('4,321.98')
                ->assertDontSee('4321.98');
        }

        $this->actingAs($this->admin)->get(route('products.show', $this->product))->assertSee('4,321.98');
    }

    public function test_product_name_is_html_escaped(): void
    {
        $this->product->update(['name' => '<script>alert("xss")</script>']);

        foreach ([route('products.index'), route('products.show', $this->product), route('inventory.stock')] as $url) {
            $this->actingAs($this->storekeeper)
                ->get($url)
                ->assertOk()
                ->assertDontSee('<script>alert("xss")</script>', false)
                ->assertSee('&lt;script&gt;', false);
        }
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'wrong-password']);
        }

        $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertStringStartsWith('Too many login attempts.', session('errors')->first('email'));

        $this->assertGuest();
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $this->get(route('login'));
        $sessionIdBeforeLogin = session()->getId();

        $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->admin);
        $this->assertNotSame($sessionIdBeforeLogin, session()->getId());
    }

    public function test_logout_requires_post_and_ends_the_session(): void
    {
        $this->actingAs($this->admin)->get('/logout')->assertMethodNotAllowed();

        $this->actingAs($this->admin)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_https_from_the_hosting_proxy_is_trusted(): void
    {
        $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get(route('login'))
            ->assertSee('action="https://', false)
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_invalid_date_filters_are_rejected_instead_of_crashing(): void
    {
        $this->actingAs($this->storekeeper)
            ->get(route('inventory.history', ['from_date' => 'not-a-date']))
            ->assertRedirect()
            ->assertSessionHasErrors('from_date');

        $this->actingAs($this->admin)
            ->get(route('activity-logs.index', ['to_date' => 'not-a-date']))
            ->assertRedirect()
            ->assertSessionHasErrors('to_date');
    }

    public function test_storekeeper_cannot_see_history_of_inactive_products(): void
    {
        $hiddenProduct = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Discontinued Hidden Regulator',
            'sku' => 'HID-REG-01',
            'purchase_price' => 100,
            'selling_price' => 150,
            'minimum_selling_price' => 120,
            'current_stock' => 3,
            'low_stock_threshold' => 0,
            'status' => 'inactive',
        ]);

        StockHistory::create([
            'product_id' => $hiddenProduct->id,
            'user_id' => $this->admin->id,
            'previous_quantity' => 0,
            'quantity_changed' => 3,
            'new_quantity' => 3,
            'type' => 'Stock Added',
            'reason' => 'Old stock',
        ]);

        $this->actingAs($this->storekeeper)->get(route('inventory.history'))->assertOk()->assertDontSee('Discontinued Hidden Regulator');
        $this->actingAs($this->storekeeper)->get(route('dashboard'))->assertOk()->assertDontSee('Discontinued Hidden Regulator');

        $this->actingAs($this->admin)->get(route('inventory.history'))->assertSee('Discontinued Hidden Regulator');
    }

    public function test_user_password_must_be_at_least_eight_characters(): void
    {
        $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Short Password',
            'email' => 'short@store.com',
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
            'role' => 'storekeeper',
            'status' => 'active',
        ])->assertSessionHasErrors('password');

        $this->actingAs($this->admin)->put(route('users.password.update', $this->storekeeper), [
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'short@store.com']);
    }

    /**
     * Every route that requires a logged-in user.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function protectedRoutes(): array
    {
        return [
            ['GET', route('dashboard')],
            ['GET', route('products.index')],
            ['GET', route('products.show', $this->product)],
            ['GET', route('inventory.stock')],
            ['GET', route('inventory.history')],
            ['POST', route('inventory.stock.adjust')],
            ['GET', route('categories.index')],
            ['GET', route('bills.index')],
            ['GET', route('bills.create')],
            ['POST', route('bills.store')],
            ['GET', route('bills.show', $this->bill)],
            ['GET', route('bills.print', $this->bill)],
            ['GET', route('bills.pdf', $this->bill)],
            ['PUT', route('bills.options.update', $this->bill)],
            ['POST', route('logout')],
            ...$this->adminRoutes(),
        ];
    }

    /**
     * Every route reserved for the admin.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function adminRoutes(): array
    {
        return [
            ['GET', route('products.create')],
            ['POST', route('products.store')],
            ['GET', route('products.edit', $this->product)],
            ['PUT', route('products.update', $this->product)],
            ['DELETE', route('products.destroy', $this->product)],
            ['GET', route('categories.create')],
            ['POST', route('categories.store')],
            ['GET', route('categories.edit', $this->category)],
            ['PUT', route('categories.update', $this->category)],
            ['DELETE', route('categories.destroy', $this->category)],
            ['GET', route('users.index')],
            ['GET', route('users.create')],
            ['POST', route('users.store')],
            ['GET', route('users.edit', $this->storekeeper)],
            ['PUT', route('users.update', $this->storekeeper)],
            ['DELETE', route('users.destroy', $this->storekeeper)],
            ['PUT', route('users.password.update', $this->storekeeper)],
            ['GET', route('activity-logs.index')],
            ['GET', route('settings.index')],
            ['PUT', route('settings.update')],
            ['POST', route('bills.cancel', $this->bill)],
            ['GET', route('bill-settings.edit')],
            ['PUT', route('bill-settings.update')],
            ['GET', route('bill-settings.preview')],
        ];
    }
}
