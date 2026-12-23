<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->category = Category::create([
            'name' => 'Wires & Cables',
            'slug' => 'wires-and-cables',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_create_product_with_opening_stock_history(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'category_id' => $this->category->id,
            'name' => 'Polycab 1.5 Sqmm Copper Wire Red 90m',
            'sku' => 'WIR-PLY-15R',
            'brand' => 'Polycab',
            'model_number' => 'Optima FR 1.5',
            'purchase_price' => 1250.00,
            'selling_price' => 1650.00,
            'minimum_selling_price' => 1500.00,
            'current_stock' => 25,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ]);

        $product = Product::where('sku', 'WIR-PLY-15R')->first();
        $this->assertNotNull($product);
        $this->assertEquals(25, $product->current_stock);

        // Assert initial stock history created
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $product->id,
            'new_quantity' => 25,
            'type' => 'Stock Added',
        ]);

        $response->assertRedirect(route('products.show', $product));
    }

    public function test_minimum_selling_price_cannot_exceed_selling_price(): void
    {
        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'category_id' => $this->category->id,
            'name' => 'Invalid Price Product',
            'sku' => 'INV-001',
            'purchase_price' => 100.00,
            'selling_price' => 150.00,
            'minimum_selling_price' => 180.00, // Invalid: min > selling
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors('minimum_selling_price');
        $this->assertDatabaseMissing('products', ['sku' => 'INV-001']);
    }

    public function test_sku_must_be_unique(): void
    {
        Product::create([
            'category_id' => $this->category->id,
            'name' => 'Existing Product',
            'sku' => 'DUP-SKU-01',
            'purchase_price' => 100,
            'selling_price' => 150,
            'minimum_selling_price' => 120,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'category_id' => $this->category->id,
            'name' => 'Another Product',
            'sku' => 'DUP-SKU-01',
            'purchase_price' => 100,
            'selling_price' => 150,
            'minimum_selling_price' => 120,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $response->assertSessionHasErrors('sku');
    }

    public function test_product_search_supports_forgiving_partial_matching(): void
    {
        $p1 = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Polycab 1.5 Sqmm Copper Wire Red 90m',
            'sku' => 'WIR-PLY-15R',
            'brand' => 'Polycab',
            'purchase_price' => 1200,
            'selling_price' => 1600,
            'minimum_selling_price' => 1500,
            'current_stock' => 20,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ]);

        $p2 = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Havells 2.5 Sqmm Copper Wire Blue',
            'sku' => 'WIR-HAV-25B',
            'brand' => 'Havells',
            'purchase_price' => 2000,
            'selling_price' => 2500,
            'minimum_selling_price' => 2300,
            'current_stock' => 15,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ]);

        // Search for partial terms "polycab 1.5 red"
        $response = $this->actingAs($this->admin)->get(route('products.index', ['search' => 'polycab 1.5 red']));

        $response->assertStatus(200);
        $response->assertSee('WIR-PLY-15R');
        $response->assertDontSee('WIR-HAV-25B');
    }

    public function test_admin_can_update_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Old Product Name',
            'sku' => 'UPD-001',
            'purchase_price' => 50,
            'selling_price' => 80,
            'minimum_selling_price' => 70,
            'current_stock' => 10,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->put(route('products.update', $product), [
            'category_id' => $this->category->id,
            'name' => 'Updated Product Name',
            'sku' => 'UPD-001',
            'purchase_price' => 55,
            'selling_price' => 90,
            'minimum_selling_price' => 85,
            'current_stock' => 15,
            'low_stock_threshold' => 3,
            'status' => 'active',
        ]);

        $response->assertRedirect(route('products.show', $product));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
            'selling_price' => 90.00,
            'current_stock' => 15,
        ]);
    }

    public function test_deleted_product_sku_can_be_reused(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Old Wire',
            'sku' => 'WIR-REUSE',
            'purchase_price' => 50,
            'selling_price' => 80,
            'minimum_selling_price' => 70,
            'current_stock' => 0,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);
        $this->actingAs($this->admin)->delete(route('products.destroy', $product));

        $response = $this->actingAs($this->admin)->post(route('products.store'), [
            'category_id' => $this->category->id,
            'name' => 'New Wire',
            'sku' => 'WIR-REUSE',
            'purchase_price' => 60,
            'selling_price' => 90,
            'minimum_selling_price' => 80,
            'current_stock' => 0,
            'low_stock_threshold' => 2,
            'status' => 'active',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('products', ['name' => 'New Wire', 'sku' => 'WIR-REUSE', 'deleted_at' => null]);
    }

    public function test_edit_form_keeps_inactive_current_category_selectable(): void
    {
        $inactiveCategory = Category::create(['name' => 'Discontinued Range', 'status' => 'inactive']);
        $product = Product::create([
            'category_id' => $inactiveCategory->id,
            'name' => 'Legacy Switch',
            'sku' => 'SWT-OLD',
            'purchase_price' => 10,
            'selling_price' => 20,
            'minimum_selling_price' => 15,
            'current_stock' => 3,
            'low_stock_threshold' => 1,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('products.edit', $product));

        $response->assertOk();
        $response->assertSee('Discontinued Range');
    }

    public function test_product_page_shows_latest_ten_stock_changes_and_links_to_the_rest(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Busy Cable',
            'sku' => 'WIR-BUSY',
            'purchase_price' => 10,
            'selling_price' => 20,
            'minimum_selling_price' => 15,
            'current_stock' => 12,
            'low_stock_threshold' => 1,
            'status' => 'active',
        ]);

        foreach (range(1, 12) as $entry) {
            StockHistory::create([
                'product_id' => $product->id,
                'user_id' => $this->admin->id,
                'previous_quantity' => $entry - 1,
                'quantity_changed' => 1,
                'new_quantity' => $entry,
                'type' => 'Stock Added',
                'reason' => "Delivery number {$entry}",
            ])->forceFill(['created_at' => now()->subMinutes(100 - $entry)])->save();
        }

        $this->actingAs($this->admin)->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('12 entries')
            ->assertSee('Delivery number 12')
            ->assertDontSee('Delivery number 2<', false)
            ->assertSee(route('inventory.history', ['product_id' => $product->id]));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function editPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'Havells 2.5 Sqmm Wire',
            'sku' => 'WIR-HAV-25',
            'purchase_price' => 2100,
            'selling_price' => 2700,
            'minimum_selling_price' => 2450,
            'current_stock' => 10,
            'original_stock' => 10,
            'low_stock_threshold' => 3,
            'status' => 'active',
        ], $overrides);
    }

    private function wireWithStock(int $stock): Product
    {
        return Product::create([
            'category_id' => $this->category->id,
            'name' => 'Havells 2.5 Sqmm Wire',
            'sku' => 'WIR-HAV-25',
            'purchase_price' => 2100,
            'selling_price' => 2650,
            'minimum_selling_price' => 2450,
            'current_stock' => $stock,
            'low_stock_threshold' => 3,
            'status' => 'active',
        ]);
    }

    public function test_price_edit_keeps_stock_sold_while_the_form_was_open(): void
    {
        // The form was opened at 10; a bill sold 2 before the admin pressed save.
        $product = $this->wireWithStock(8);

        $response = $this->actingAs($this->admin)->put(route('products.update', $product), $this->editPayload());

        $response->assertRedirect(route('products.show', $product));
        $product->refresh();
        $this->assertEquals(2700.00, $product->selling_price);
        $this->assertSame(8, $product->current_stock);
        $this->assertDatabaseMissing('stock_histories', ['product_id' => $product->id, 'type' => 'Manual Adjustment']);
    }

    public function test_stock_edit_is_refused_when_stock_moved_while_the_form_was_open(): void
    {
        $product = $this->wireWithStock(8);

        $response = $this->actingAs($this->admin)
            ->from(route('products.edit', $product))
            ->put(route('products.update', $product), $this->editPayload(['current_stock' => 20]));

        $response->assertRedirect(route('products.edit', $product));
        $response->assertSessionHasErrors([
            'current_stock' => 'Stock changed from 10 to 8 while you were editing (a sale or adjustment was saved). Check the new number and save again.',
        ]);
        $product->refresh();
        $this->assertSame(8, $product->current_stock);
        $this->assertEquals(2650.00, $product->selling_price);
    }

    public function test_stock_edit_is_saved_with_history_when_nothing_changed_meanwhile(): void
    {
        $product = $this->wireWithStock(10);

        $this->actingAs($this->admin)
            ->put(route('products.update', $product), $this->editPayload(['current_stock' => 14]))
            ->assertRedirect(route('products.show', $product));

        $this->assertSame(14, $product->refresh()->current_stock);
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $product->id,
            'previous_quantity' => 10,
            'quantity_changed' => 4,
            'new_quantity' => 14,
            'type' => 'Manual Adjustment',
        ]);
    }

    public function test_edit_form_sends_the_stock_it_showed(): void
    {
        $product = $this->wireWithStock(7);

        $this->actingAs($this->admin)
            ->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('name="original_stock" value="7"', false);
    }
}
