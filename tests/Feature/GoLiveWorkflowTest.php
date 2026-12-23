<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The whole life of a new live install, from an empty database, through real HTTP requests:
 * first admin → demo data → staff account → staff sells → admin cancels → demo data removed →
 * real products → real bill.
 */
class GoLiveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function logIn(string $email, string $password): void
    {
        $this->post(route('login'), ['email' => $email, 'password' => $password])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    private function logOut(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function billPayload(array $items): array
    {
        return [
            'bill_date' => now()->toDateString(),
            'customer_name' => 'Walk-in Customer',
            'is_gst_bill' => '1',
            'is_inter_state' => '0',
            'options' => ['show_customer_details', 'show_tax_breakdown'],
            'items' => $items,
        ];
    }

    public function test_new_live_install_from_empty_database_to_real_billing(): void
    {
        // 1. Server start: first owner account and sample products.
        $this->artisan('app:create-admin', ['--if-none' => true, '--name' => 'Niraj', '--email' => 'owner@shop.test', '--password' => 'owner-pass-1'])->assertSuccessful();
        $this->artisan('app:load-demo-data')->assertSuccessful();
        $this->assertSame(1, User::count());

        $wire = Product::where('sku', 'WIR-PLY-15R')->sole();
        $startStock = $wire->current_stock;

        // 2. Owner logs in, fills shop details and creates a staff login.
        $this->logIn('owner@shop.test', 'owner-pass-1');
        $this->put(route('settings.update'), [
            'store_name' => 'Niraj Aqua Electric',
            'store_address' => 'Station Road, Gorakhpur',
            'store_phone' => '9800000000',
            'currency_symbol' => '₹',
            'default_low_stock_threshold' => 5,
            'allow_storekeeper_adjust_stock' => '1',
        ])->assertSessionHas('success');
        $this->post(route('users.store'), [
            'name' => 'Ramesh Staff',
            'email' => 'staff@shop.test',
            'password' => 'staff-pass-1',
            'password_confirmation' => 'staff-pass-1',
            'role' => 'storekeeper',
            'status' => 'active',
        ])->assertRedirect(route('users.index'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Stock Value');
        $this->logOut();

        // 3. Staff logs in: can search and see selling + minimum price, never the purchase price.
        $this->logIn('staff@shop.test', 'staff-pass-1');
        $this->get(route('products.index', ['search' => 'polycab 1.5 red']))
            ->assertOk()
            ->assertSee('Polycab 1.5 Sqmm Copper Wire Red 90m');
        $this->get(route('products.show', $wire))
            ->assertOk()
            ->assertSee('1,650')
            ->assertSee('1,500')
            ->assertDontSee('1,250')
            ->assertDontSee('Purchase Price');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Stock Value');
        foreach (['users.index', 'settings.index', 'bill-settings.edit', 'activity-logs.index', 'products.create'] as $adminRoute) {
            $this->get(route($adminRoute))->assertForbidden();
        }

        // 4. Staff receives stock, then sells: below the minimum price is refused, at a bargained price it works.
        $this->post(route('inventory.stock.adjust'), [
            'product_id' => $wire->id, 'type' => 'Stock Added', 'quantity' => 5, 'reason' => 'New delivery',
        ])->assertSessionHas('success');
        $this->assertSame($startStock + 5, $wire->refresh()->current_stock);

        $this->post(route('bills.store'), $this->billPayload([
            ['product_id' => $wire->id, 'quantity' => 2, 'unit_price' => 1400, 'gst_rate' => 18],
        ]))->assertSessionHasErrors('items.0.unit_price');
        $this->assertSame(0, Bill::count());

        $this->post(route('bills.store'), $this->billPayload([
            ['product_id' => $wire->id, 'quantity' => 2, 'unit_price' => 1500, 'gst_rate' => 18],
            ['name' => 'Fitting charges', 'quantity' => 1, 'unit_price' => 200, 'gst_rate' => 18],
        ]));
        $bill = Bill::sole();
        $this->assertEquals(3200.00, $bill->grand_total);
        $this->assertSame('Station Road, Gorakhpur', $bill->seller_details['address']);
        $this->assertSame($startStock + 3, $wire->refresh()->current_stock);

        $pdf = $this->get(route('bills.pdf', $bill));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->get(route('bills.print', $bill))->assertOk()->assertSee($bill->bill_number);
        $this->post(route('bills.cancel', $bill), ['cancel_reason' => 'Try'])->assertForbidden();
        $this->logOut();

        // 5. Owner cancels the bill: stock comes back.
        $this->logIn('owner@shop.test', 'owner-pass-1');
        $this->post(route('bills.cancel', $bill), ['cancel_reason' => 'Customer returned the goods'])
            ->assertSessionHas('success');
        $this->assertTrue($bill->refresh()->isCancelled());
        $this->assertSame($startStock + 5, $wire->refresh()->current_stock);

        // 6. Owner removes the demo data and adds real products.
        $this->post(route('settings.inventory.clear'), ['current_password' => 'owner-pass-1', 'confirmation' => 'DELETE'])
            ->assertRedirect(route('settings.index'));
        $this->assertSame(0, Product::withTrashed()->count());
        $this->assertSame(0, Bill::count());
        $this->assertSame(2, User::count());

        $this->post(route('categories.store'), ['name' => 'Fans', 'status' => 'active'])
            ->assertRedirect(route('categories.index'));
        $this->post(route('products.store'), [
            'category_id' => Category::where('name', 'Fans')->value('id'),
            'name' => 'Usha Ceiling Fan 1200mm',
            'sku' => 'fan-usha-1200',
            'hsn_code' => '8414',
            'gst_rate' => 18,
            'purchase_price' => 1500,
            'selling_price' => 2360,
            'minimum_selling_price' => 2200,
            'current_stock' => 6,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ])->assertSessionHas('success');
        $fan = Product::where('sku', 'FAN-USHA-1200')->sole();
        $this->logOut();

        // 7. Staff makes the first real bill.
        $this->logIn('staff@shop.test', 'staff-pass-1');
        $this->post(route('bills.store'), $this->billPayload([
            ['product_id' => $fan->id, 'quantity' => 1, 'unit_price' => 2360, 'gst_rate' => 18],
        ]));
        $realBill = Bill::sole();
        $this->assertEquals(2000.00, $realBill->taxable_amount);
        $this->assertEquals(180.00, $realBill->cgst_amount);
        $this->assertEquals(180.00, $realBill->sgst_amount);
        $this->assertEquals(2360.00, $realBill->grand_total);
        $this->assertSame(5, $fan->refresh()->current_stock);
        $this->logOut();

        // 8. Owner deactivates the staff login: it stops working at once.
        $this->logIn('owner@shop.test', 'owner-pass-1');
        $staff = User::where('email', 'staff@shop.test')->sole();
        $this->put(route('users.update', $staff), [
            'name' => $staff->name, 'email' => $staff->email, 'role' => 'storekeeper', 'status' => 'inactive',
        ])->assertRedirect(route('users.index'));
        $this->logOut();

        $this->post(route('login'), ['email' => 'staff@shop.test', 'password' => 'staff-pass-1'])
            ->assertSessionHasErrors(['email' => 'Your account has been deactivated. Please contact the administrator.']);
        $this->assertGuest();
    }
}
