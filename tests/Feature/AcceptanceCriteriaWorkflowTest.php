<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcceptanceCriteriaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_admin_and_storekeeper_acceptance_workflow(): void
    {
        Storage::fake('public');

        // Step 1: Users exist
        $admin = User::create([
            'name' => 'Store Owner (Admin)',
            'email' => 'admin@store.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $storekeeper = User::create([
            'name' => 'Ramesh Storekeeper',
            'email' => 'storekeeper@store.com',
            'password' => Hash::make('password'),
            'role' => 'storekeeper',
            'status' => 'active',
        ]);

        // === ADMIN WORKFLOW ===
        // Admin logs in
        $loginRes = $this->post('/login', [
            'email' => 'admin@store.com',
            'password' => 'password',
        ]);
        $loginRes->assertRedirect(route('dashboard'));

        // Admin creates category "LED Bulbs"
        $catRes = $this->actingAs($admin)->post(route('categories.store'), [
            'name' => 'LED Bulbs',
            'description' => 'Energy saving bulbs',
            'status' => 'active',
        ]);
        $catRes->assertRedirect(route('categories.index'));
        $category = Category::where('name', 'LED Bulbs')->first();
        $this->assertNotNull($category);

        // Admin creates product: Philips LED Bulb 9W
        $png1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $img1 = UploadedFile::fake()->createWithContent('philips_front.png', $png1);
        $img2 = UploadedFile::fake()->createWithContent('philips_box.png', $png1);

        $prodRes = $this->actingAs($admin)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Philips LED Bulb 9W',
            'sku' => 'PHI-LED-9W',
            'brand' => 'Philips',
            'model_number' => 'Stellar 9W B22',
            'purchase_price' => 75.00,
            'selling_price' => 120.00,
            'minimum_selling_price' => 100.00,
            'current_stock' => 50,
            'low_stock_threshold' => 10,
            'status' => 'active',
            'images' => [$img1, $img2],
        ]);

        $product = Product::where('sku', 'PHI-LED-9W')->first();
        $this->assertNotNull($product);
        $prodRes->assertRedirect(route('products.show', $product));

        // Product appears in All Products
        $allProdRes = $this->actingAs($admin)->get(route('products.index'));
        $allProdRes->assertStatus(200);
        $allProdRes->assertSee('Philips LED Bulb 9W');

        // Admin can search it
        $searchRes = $this->actingAs($admin)->get(route('products.index', ['search' => 'Philips']));
        $searchRes->assertStatus(200);
        $searchRes->assertSee('Philips LED Bulb 9W');

        // Admin can edit it
        $editPageRes = $this->actingAs($admin)->get(route('products.edit', $product));
        $editPageRes->assertStatus(200);

        // Admin can change its stock
        $stockRes = $this->actingAs($admin)->post(route('inventory.stock.adjust'), [
            'product_id' => $product->id,
            'type' => 'Stock Added',
            'quantity' => 15,
            'reason' => 'New stock received from Philips distributor',
        ]);
        $stockRes->assertSessionHas('success');
        $product->refresh();
        $this->assertEquals(65, $product->current_stock);

        // Stock history records the change
        $this->assertDatabaseHas('stock_histories', [
            'product_id' => $product->id,
            'previous_quantity' => 50,
            'quantity_changed' => 15,
            'new_quantity' => 65,
            'reason' => 'New stock received from Philips distributor',
        ]);

        // Admin can see purchase price and profit margins
        $adminView = $this->actingAs($admin)->get(route('products.show', $product));
        $adminView->assertStatus(200);
        $adminView->assertSee('75.00'); // Purchase price
        $adminView->assertSee('120.00'); // Selling price
        $adminView->assertSee('100.00'); // Minimum price
        $adminView->assertSee('Owner Only Financials');

        // === STOREKEEPER WORKFLOW ===
        // Storekeeper logs in
        $skLoginRes = $this->post('/login', [
            'email' => 'storekeeper@store.com',
            'password' => 'password',
        ]);
        $skLoginRes->assertRedirect(route('dashboard'));

        // Storekeeper sees simple dashboard
        $skDashRes = $this->actingAs($storekeeper)->get(route('dashboard'));
        $skDashRes->assertStatus(200);
        $skDashRes->assertSee('Quick Product');
        $skDashRes->assertDontSee('Purchase cost base'); // Admin stock value card hidden

        // Storekeeper searches: "Philips"
        $skSearchRes = $this->actingAs($storekeeper)->get(route('products.index', ['search' => 'Philips']));
        $skSearchRes->assertStatus(200);
        $skSearchRes->assertSee('Philips LED Bulb 9W');

        // Storekeeper opens product
        $skView = $this->actingAs($storekeeper)->get(route('products.show', $product));
        $skView->assertStatus(200);
        $skView->assertSee('Philips LED Bulb 9W');
        $skView->assertSee('120.00'); // Selling price
        $skView->assertSee('100.00'); // Minimum price
        $skView->assertSee('65'); // Current stock count
        $skView->assertSee('pcs');
        $skView->assertSee('Philips'); // Brand

        // Storekeeper CANNOT see purchase price
        $skView->assertDontSee('75.00');
        $skView->assertDontSee('Owner Only Financials');

        // Storekeeper CANNOT delete product
        $this->actingAs($storekeeper)->delete(route('products.destroy', $product))->assertStatus(403);

        // Storekeeper CANNOT access restricted URLs directly
        $this->actingAs($storekeeper)->get(route('products.create'))->assertStatus(403);
        $this->actingAs($storekeeper)->get(route('categories.index'))->assertStatus(403);
        $this->actingAs($storekeeper)->get(route('categories.create'))->assertStatus(403);
        $this->actingAs($storekeeper)->get(route('users.index'))->assertStatus(403);
        $this->actingAs($storekeeper)->get(route('settings.index'))->assertStatus(403);
        $this->actingAs($storekeeper)->get(route('activity-logs.index'))->assertStatus(403);
    }
}
