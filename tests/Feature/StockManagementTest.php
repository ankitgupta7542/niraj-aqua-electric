<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $category = Category::create([
            'name' => 'Fans',
            'slug' => 'fans',
            'status' => 'active',
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Crompton 1200mm Ceiling Fan',
            'sku' => 'FAN-CRP-1200',
            'purchase_price' => 1400,
            'selling_price' => 1900,
            'minimum_selling_price' => 1800,
            'current_stock' => 20,
            'low_stock_threshold' => 5,
            'status' => 'active',
        ]);
    }

    public function test_can_add_stock_and_record_history(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Stock Added',
            'quantity' => 10,
            'reason' => 'New factory shipment received',
        ]);

        $response->assertSessionHas('success');
        $this->product->refresh();
        $this->assertEquals(30, $this->product->current_stock);

        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'previous_quantity' => 20,
            'quantity_changed' => 10,
            'new_quantity' => 30,
            'type' => 'Stock Added',
            'reason' => 'New factory shipment received',
        ]);
    }

    public function test_can_remove_stock_and_record_history(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Stock Removed',
            'quantity' => 5,
            'reason' => 'Bulk counter sale',
        ]);

        $response->assertSessionHas('success');
        $this->product->refresh();
        $this->assertEquals(15, $this->product->current_stock);

        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'user_id' => $this->admin->id,
            'previous_quantity' => 20,
            'quantity_changed' => -5,
            'new_quantity' => 15,
            'type' => 'Stock Removed',
            'reason' => 'Bulk counter sale',
        ]);
    }

    public function test_cannot_remove_more_stock_than_available(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Stock Removed',
            'quantity' => 50, // More than 20
            'reason' => 'Invalid excess removal',
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->product->refresh();
        $this->assertEquals(20, $this->product->current_stock);
    }

    public function test_can_perform_manual_adjustment(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Manual Adjustment',
            'quantity' => 35,
            'reason' => 'Physical stock count audit',
        ]);

        $response->assertSessionHas('success');
        $this->product->refresh();
        $this->assertEquals(35, $this->product->current_stock);

        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $this->product->id,
            'new_quantity' => 35,
            'type' => 'Manual Adjustment',
        ]);
    }

    public function test_manual_adjustment_can_set_stock_to_zero(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Manual Adjustment',
            'quantity' => 0,
            'reason' => 'All units damaged',
        ]);

        $response->assertSessionHas('success');
        $this->assertSame(0, $this->product->refresh()->current_stock);
    }

    public function test_adding_zero_stock_is_rejected(): void
    {
        $response = $this->actingAs($this->admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Stock Added',
            'quantity' => 0,
            'reason' => 'Nothing',
        ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertSame(20, $this->product->refresh()->current_stock);
    }

    public function test_storekeeper_cannot_adjust_stock_of_inactive_product(): void
    {
        $storekeeper = User::factory()->create(['role' => 'storekeeper', 'status' => 'active']);
        $this->product->update(['status' => 'inactive']);

        $response = $this->actingAs($storekeeper)->post(route('inventory.stock.adjust'), [
            'product_id' => $this->product->id,
            'type' => 'Stock Removed',
            'quantity' => 5,
            'reason' => 'Sold',
        ]);

        $response->assertForbidden();
        $this->assertSame(20, $this->product->refresh()->current_stock);
        $this->assertDatabaseCount('stock_histories', 0);
    }
}
