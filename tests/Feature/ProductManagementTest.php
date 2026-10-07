<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_admin_can_create_product_with_images_and_stock_history(): void
    {
        Storage::fake('public');

        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file1 = UploadedFile::fake()->createWithContent('wire1.png', $pngContent);
        $file2 = UploadedFile::fake()->createWithContent('wire2.png', $pngContent);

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
            'images' => [$file1, $file2],
        ]);

        $product = Product::where('sku', 'WIR-PLY-15R')->first();
        $this->assertNotNull($product);
        $this->assertEquals(25, $product->current_stock);
        $this->assertCount(2, $product->images);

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
}
