<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Models\StockHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        $search = $request->query('search');
        $categoryId = $request->query('category_id');
        $stockStatus = $request->query('stock_status');
        $brand = $request->query('brand');
        $status = $isAdmin ? $request->query('status') : 'active';
        $sort = $request->query('sort', 'newest');

        $query = Product::with(['category', 'images'])
            ->when(! $isAdmin, fn($q) => $q->active())
            ->search($search)
            ->filter([
                'category_id' => $categoryId,
                'stock_status' => $stockStatus,
                'brand' => $brand,
                'status' => $status,
            ])
            ->applySort($sort);

        $products = $query->paginate(15)->withQueryString();

        $categories = Category::active()->orderBy('name')->get();
        $brands = Product::when(! $isAdmin, fn($q) => $q->active())
            ->whereNotNull('brand')
            ->distinct()
            ->orderBy('brand')
            ->pluck('brand');

        $currencySymbol = Setting::get('currency_symbol', '₹');

        return view('products.index', compact(
            'products',
            'categories',
            'brands',
            'search',
            'categoryId',
            'stockStatus',
            'brand',
            'status',
            'sort',
            'currencySymbol',
            'isAdmin'
        ));
    }

    public function create(): View
    {
        $categories = Category::active()->orderBy('name')->get();
        $currencySymbol = Setting::get('currency_symbol', '₹');
        $defaultLowStock = Setting::get('default_low_stock_threshold', '5');

        return view('products.create', compact('categories', 'currencySymbol', 'defaultLowStock'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        DB::beginTransaction();
        try {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'sku' => strtoupper($validated['sku']),
                'brand' => $validated['brand'] ?? null,
                'model_number' => $validated['model_number'] ?? null,
                'short_description' => $validated['short_description'] ?? null,
                'description' => $validated['description'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'minimum_selling_price' => $validated['minimum_selling_price'],
                'current_stock' => $validated['current_stock'],
                'low_stock_threshold' => $validated['low_stock_threshold'],
                'status' => $validated['status'],
            ]);

            // Handle image uploads
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $file) {
                    $filename = Str::random(24) . '.' . $file->getClientOriginalExtension();
                    $path = $file->storeAs('products', $filename, 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $index + 1,
                        'is_primary' => $index === 0,
                    ]);
                }
            }

            // Record initial stock if > 0
            if ($product->current_stock > 0) {
                StockHistory::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'previous_quantity' => 0,
                    'quantity_changed' => $product->current_stock,
                    'new_quantity' => $product->current_stock,
                    'type' => 'Stock Added',
                    'reason' => 'Initial stock registered upon product creation.',
                ]);
            }

            ActivityLog::record(
                action: 'product_created',
                entityType: 'Product',
                entityId: $product->id,
                description: "Product '{$product->name}' (SKU: {$product->sku}) created by {$user->name}."
            );

            DB::commit();

            return redirect()->route('products.show', $product)
                ->with('success', "Product '{$product->name}' created successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors([
                'error' => 'Failed to create product: ' . $e->getMessage(),
            ]);
        }
    }

    public function show(Product $product): View
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        // If inactive and not admin, deny
        if (! $isAdmin && $product->status !== 'active') {
            abort(404, 'Product not found.');
        }

        $product->load(['category', 'images', 'stockHistories.user']);
        $currencySymbol = Setting::get('currency_symbol', '₹');

        return view('products.show', compact('product', 'isAdmin', 'currencySymbol'));
    }

    public function edit(Product $product): View
    {
        $categories = Category::active()->orderBy('name')->get();
        $currencySymbol = Setting::get('currency_symbol', '₹');
        $product->load('images');

        return view('products.edit', compact('product', 'categories', 'currencySymbol'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        DB::beginTransaction();
        try {
            $oldPurchase = $product->purchase_price;
            $oldSelling = $product->selling_price;
            $oldMin = $product->minimum_selling_price;
            $oldStock = $product->current_stock;

            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'sku' => strtoupper($validated['sku']),
                'brand' => $validated['brand'] ?? null,
                'model_number' => $validated['model_number'] ?? null,
                'short_description' => $validated['short_description'] ?? null,
                'description' => $validated['description'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'minimum_selling_price' => $validated['minimum_selling_price'],
                'current_stock' => $validated['current_stock'],
                'low_stock_threshold' => $validated['low_stock_threshold'],
                'status' => $validated['status'],
            ]);

            // If stock changed directly via edit form, record stock history
            if ($oldStock != $product->current_stock) {
                $change = $product->current_stock - $oldStock;
                StockHistory::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'previous_quantity' => $oldStock,
                    'quantity_changed' => $change,
                    'new_quantity' => $product->current_stock,
                    'type' => 'Manual Adjustment',
                    'reason' => 'Direct stock update from product edit screen.',
                ]);
            }

            // Handle new images upload
            if ($request->hasFile('images')) {
                $currentMaxSort = $product->images()->max('sort_order') ?? 0;
                $hasPrimary = $product->images()->where('is_primary', true)->exists();

                foreach ($request->file('images') as $idx => $file) {
                    $filename = Str::random(24) . '.' . $file->getClientOriginalExtension();
                    $path = $file->storeAs('products', $filename, 'public');

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'sort_order' => $currentMaxSort + $idx + 1,
                        'is_primary' => (! $hasPrimary && $idx === 0),
                    ]);
                }
            }

            // Log price changes if changed
            $priceNote = '';
            if ($oldSelling != $product->selling_price || $oldMin != $product->minimum_selling_price || $oldPurchase != $product->purchase_price) {
                $priceNote = " Prices updated: Selling ₹{$oldSelling} -> ₹{$product->selling_price}, Min ₹{$oldMin} -> ₹{$product->minimum_selling_price}.";
            }

            ActivityLog::record(
                action: 'product_updated',
                entityType: 'Product',
                entityId: $product->id,
                description: "Product '{$product->name}' updated by {$user->name}.{$priceNote}"
            );

            DB::commit();

            return redirect()->route('products.show', $product)
                ->with('success', "Product '{$product->name}' updated successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->withErrors([
                'error' => 'Failed to update product: ' . $e->getMessage(),
            ]);
        }
    }

    public function destroy(Product $product): RedirectResponse
    {
        $user = Auth::user();
        $name = $product->name;
        $id = $product->id;

        $product->delete();

        ActivityLog::record(
            action: 'product_deleted',
            entityType: 'Product',
            entityId: $id,
            description: "Product '{$name}' (ID: {$id}) soft deleted by {$user->name}."
        );

        return redirect()->route('products.index')
            ->with('success', "Product '{$name}' deleted successfully.");
    }
}

