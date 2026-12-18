<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $storekeeper;

    private Product $fan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->storekeeper = User::factory()->create(['role' => 'storekeeper', 'status' => 'active']);

        $category = Category::create(['name' => 'Fans', 'slug' => 'fans', 'status' => 'active']);

        $this->fan = Product::create([
            'category_id' => $category->id,
            'name' => 'Crompton Ceiling Fan',
            'sku' => 'FAN-CRP-01',
            'hsn_code' => '8414',
            'gst_rate' => 18,
            'purchase_price' => 777.77,
            'selling_price' => 1180,
            'minimum_selling_price' => 1100,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function billPayload(array $items, array $overrides = []): array
    {
        return array_merge([
            'bill_date' => now()->toDateString(),
            'customer_name' => 'Ramesh Kumar',
            'customer_phone' => '9876500000',
            'is_gst_bill' => '1',
            'options' => ['show_shop_gstin', 'show_customer_details', 'show_tax_breakdown'],
            'items' => $items,
        ], $overrides);
    }

    public function test_staff_can_make_a_gst_bill_that_reduces_stock(): void
    {
        $response = $this->actingAs($this->storekeeper)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 2, 'unit_price' => 1180, 'gst_rate' => 18],
        ]));

        $bill = Bill::sole();
        $response->assertRedirect(route('bills.show', $bill));

        $this->assertSame('INV-'.str_pad((string) $bill->id, 4, '0', STR_PAD_LEFT), $bill->bill_number);
        $this->assertEquals(2000.00, $bill->taxable_amount);
        $this->assertEquals(180.00, $bill->cgst_amount);
        $this->assertEquals(180.00, $bill->sgst_amount);
        $this->assertEquals(2360.00, $bill->grand_total);
        $this->assertSame(8, $this->fan->refresh()->current_stock);
        $this->assertDatabaseHas('bill_items', ['bill_id' => $bill->id, 'product_id' => $this->fan->id, 'hsn_code' => '8414', 'quantity' => 2]);
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->fan->id,
            'quantity_changed' => -2,
            'new_quantity' => 8,
            'reason' => "Sold on bill {$bill->bill_number}",
        ]);
    }

    public function test_staff_cannot_bill_below_the_minimum_price(): void
    {
        $this->actingAs($this->storekeeper)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 1, 'unit_price' => 1050, 'gst_rate' => 18],
        ]))->assertSessionHasErrors('items.0.unit_price');

        $this->assertDatabaseCount('bills', 0);
        $this->assertSame(10, $this->fan->refresh()->current_stock);
    }

    public function test_admin_can_bill_below_the_minimum_price(): void
    {
        $this->actingAs($this->admin)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 1, 'unit_price' => 1050, 'gst_rate' => 18],
        ]))->assertSessionHasNoErrors();

        $this->assertEquals(1050.00, Bill::sole()->grand_total);
    }

    public function test_cannot_bill_more_than_stock_even_when_split_across_rows(): void
    {
        $this->actingAs($this->storekeeper)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 6, 'unit_price' => 1180, 'gst_rate' => 18],
            ['product_id' => $this->fan->id, 'quantity' => 6, 'unit_price' => 1180, 'gst_rate' => 18],
        ]))->assertSessionHasErrors('items');

        $this->assertDatabaseCount('bills', 0);
        $this->assertDatabaseCount('stock_histories', 0);
        $this->assertSame(10, $this->fan->refresh()->current_stock);
    }

    public function test_extra_item_does_not_touch_stock_and_inter_state_bill_uses_igst(): void
    {
        $this->actingAs($this->storekeeper)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 1, 'unit_price' => 1180, 'gst_rate' => 18],
            ['name' => 'Fitting charges', 'quantity' => 1, 'unit_price' => 118, 'gst_rate' => 18],
        ], ['is_inter_state' => '1', 'customer_gstin' => '27abcde1234f1z5']))->assertSessionHasNoErrors();

        $bill = Bill::sole();
        $this->assertEquals(1100.00, $bill->taxable_amount);
        $this->assertEquals(198.00, $bill->igst_amount);
        $this->assertEquals(0.00, $bill->cgst_amount);
        $this->assertSame('27ABCDE1234F1Z5', $bill->customer_gstin);
        $this->assertDatabaseHas('bill_items', ['bill_id' => $bill->id, 'product_id' => null, 'product_name' => 'Fitting charges']);
        $this->assertSame(9, $this->fan->refresh()->current_stock);
    }

    public function test_prices_without_gst_add_tax_on_top_and_plain_bills_have_no_tax(): void
    {
        Setting::set('bill_prices_include_gst', '0');

        $this->actingAs($this->admin)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 1, 'unit_price' => 1180, 'gst_rate' => 18],
        ]))->assertSessionHasNoErrors();
        $this->assertEquals(1392.00, Bill::latest('id')->first()->grand_total);

        $this->actingAs($this->admin)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 1, 'unit_price' => 1180, 'gst_rate' => 18],
        ], ['is_gst_bill' => '0']))->assertSessionHasNoErrors();

        $plainBill = Bill::latest('id')->first();
        $this->assertFalse($plainBill->is_gst_bill);
        $this->assertEquals(0.0, $plainBill->taxTotal());
        $this->assertEquals(1180.00, $plainBill->grand_total);
    }

    public function test_invalid_customer_gstin_is_rejected(): void
    {
        $this->actingAs($this->storekeeper)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 1, 'unit_price' => 1180, 'gst_rate' => 18],
        ], ['customer_gstin' => 'NOT-A-GSTIN']))->assertSessionHasErrors('customer_gstin');

        $this->assertDatabaseCount('bills', 0);
    }

    public function test_bill_downloads_as_pdf_and_prints_only_the_ticked_sections(): void
    {
        Setting::set('bill_shop_gstin', '09ABCDE1234F1Z5');
        $bill = $this->makeBill(['options' => ['show_customer_details']]);

        $pdf = $this->actingAs($this->storekeeper)->get(route('bills.pdf', $bill));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAs($this->storekeeper)->get(route('bills.print', $bill))
            ->assertOk()
            ->assertSee('Ramesh Kumar')
            ->assertDontSee('09ABCDE1234F1Z5');

        $this->actingAs($this->storekeeper)->put(route('bills.options.update', $bill), ['options' => ['show_shop_gstin']])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->storekeeper)->get(route('bills.print', $bill))
            ->assertSee('09ABCDE1234F1Z5')
            ->assertDontSee('Ramesh Kumar');
    }

    public function test_admin_can_cancel_a_bill_and_stock_comes_back(): void
    {
        $bill = $this->makeBill();
        $this->assertSame(8, $this->fan->refresh()->current_stock);

        $this->actingAs($this->storekeeper)->post(route('bills.cancel', $bill), ['cancel_reason' => 'Returned'])->assertForbidden();

        $this->actingAs($this->admin)->post(route('bills.cancel', $bill), ['cancel_reason' => 'Customer returned the fan'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($bill->refresh()->isCancelled());
        $this->assertSame(10, $this->fan->refresh()->current_stock);

        $this->actingAs($this->admin)->post(route('bills.cancel', $bill), ['cancel_reason' => 'Again'])->assertSessionHasErrors('error');
        $this->assertSame(10, $this->fan->refresh()->current_stock);
    }

    public function test_bill_form_never_sends_the_purchase_price(): void
    {
        $this->actingAs($this->storekeeper)->get(route('bills.create'))
            ->assertOk()
            ->assertSee('Crompton Ceiling Fan')
            ->assertDontSee('777.77');
    }

    public function test_only_admin_can_change_bill_settings(): void
    {
        $this->actingAs($this->storekeeper)->get(route('bill-settings.edit'))->assertForbidden();

        $this->actingAs($this->admin)->put(route('bill-settings.update'), [
            'shop_gstin' => '09abcde1234f1z5',
            'shop_state' => 'Uttar Pradesh',
            'number_prefix' => 'NAE/26-27/',
            'default_gst_rate' => '12',
            'prices_include_gst' => '1',
            'gst_bill_by_default' => '1',
            'gst_bill_title' => 'Tax Invoice',
            'plain_bill_title' => 'Estimate',
            'default_options' => ['show_signature'],
            'custom_fields' => ['Payment mode', '', '', '', ''],
        ])->assertSessionHasNoErrors();

        $settings = Bill::settings();
        $this->assertSame('09ABCDE1234F1Z5', $settings['shop_gstin']);
        $this->assertSame('NAE/26-27/', $settings['number_prefix']);
        $this->assertSame(['show_signature'], $settings['default_options']);

        $this->actingAs($this->admin)->get(route('bills.create'))->assertSee('Payment mode');
        $this->actingAs($this->admin)->get(route('bill-settings.preview'))->assertOk()->assertSee('NAE/26-27/0001');

        $this->actingAs($this->admin)->put(route('bill-settings.update'), [
            'shop_gstin' => 'WRONG',
            'number_prefix' => 'INV-',
            'default_gst_rate' => '18',
            'prices_include_gst' => '1',
            'gst_bill_by_default' => '1',
            'gst_bill_title' => 'Tax Invoice',
            'plain_bill_title' => 'Bill',
        ])->assertSessionHasErrors('shop_gstin');
    }

    public function test_amount_in_words_uses_the_indian_system(): void
    {
        $this->assertSame(
            'Rupees One Lakh Twenty Three Thousand Four Hundred Fifty Six and Fifty Paise Only',
            Bill::amountInWords(123456.50)
        );
        $this->assertSame('Rupees Two Crore Five Only', Bill::amountInWords(20000005));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeBill(array $overrides = []): Bill
    {
        $this->actingAs($this->storekeeper)->post(route('bills.store'), $this->billPayload([
            ['product_id' => $this->fan->id, 'quantity' => 2, 'unit_price' => 1180, 'gst_rate' => 18],
        ], $overrides))->assertSessionHasNoErrors();

        return Bill::latest('id')->firstOrFail();
    }
}
