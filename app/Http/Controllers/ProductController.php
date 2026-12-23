<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockHistory;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

        $query = Product::with('category')
            ->when(! $isAdmin, fn ($q) => $q->active())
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
        $brands = Product::when(! $isAdmin, fn ($q) => $q->active())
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
                'hsn_code' => isset($validated['hsn_code']) ? strtoupper($validated['hsn_code']) : null,
                'gst_rate' => $validated['gst_rate'] ?? null,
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
        } catch (QueryException $e) {
            DB::rollBack();
            report($e);

            return back()->withInput()->withErrors([
                'error' => 'Product could not be saved. Please try again.',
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

        $product->load(['category', 'stockHistories' => fn ($histories) => $histories->with('user')->limit(10)])
            ->loadCount('stockHistories');
        $currencySymbol = Setting::get('currency_symbol', '₹');
        $canAdjustStock = $isAdmin || Setting::get('allow_storekeeper_adjust_stock', '1') === '1';

        return view('products.show', compact('product', 'isAdmin', 'currencySymbol', 'canAdjustStock'));
    }

    public function edit(Product $product): View
    {
        // Keep the product's current category selectable even if it has since been made inactive.
        $categories = Category::query()
            ->where(fn ($query) => $query->active()->orWhere('id', $product->category_id))
            ->orderBy('name')
            ->get();
        $currencySymbol = Setting::get('currency_symbol', '₹');

        return view('products.edit', compact('product', 'categories', 'currencySymbol'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();

        DB::beginTransaction();
        try {
            // Lock the row so a bill or stock adjustment saved meanwhile is not overwritten.
            $product = Product::lockForUpdate()->findOrFail($product->id);

            $oldPurchase = $product->purchase_price;
            $oldSelling = $product->selling_price;
            $oldMin = $product->minimum_selling_price;
            $oldStock = $product->current_stock;
            $newStock = $this->resolveEditedStock($validated, $oldStock);

            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'sku' => strtoupper($validated['sku']),
                'brand' => $validated['brand'] ?? null,
                'model_number' => $validated['model_number'] ?? null,
                'hsn_code' => isset($validated['hsn_code']) ? strtoupper($validated['hsn_code']) : null,
                'gst_rate' => $validated['gst_rate'] ?? null,
                'short_description' => $validated['short_description'] ?? null,
                'description' => $validated['description'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'purchase_price' => $validated['purchase_price'],
                'selling_price' => $validated['selling_price'],
                'minimum_selling_price' => $validated['minimum_selling_price'],
                'current_stock' => $newStock,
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

            // Log price changes if changed
            $priceNote = '';
            if ($oldSelling != $product->selling_price || $oldMin != $product->minimum_selling_price || $oldPurchase != $product->purchase_price) {
                $currency = Setting::get('currency_symbol', '₹');
                $priceNote = " Prices updated: Selling {$currency}{$oldSelling} -> {$currency}{$product->selling_price}, Min {$currency}{$oldMin} -> {$currency}{$product->minimum_selling_price}.";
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
        } catch (ValidationException $e) {
            DB::rollBack();

            throw $e;
        } catch (QueryException $e) {
            DB::rollBack();
            report($e);

            return back()->withInput()->withErrors([
                'error' => 'Product could not be updated. Please try again.',
            ]);
        }
    }

    /**
     * Work out the stock to save from the edit form without undoing sales made while the form was open.
     *
     * The form sends the stock it showed as `original_stock`. If the admin left the number alone, the
     * live stock is kept. If they typed a new number but the stock moved meanwhile, the save is refused.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveEditedStock(array $validated, int $liveStock): int
    {
        $submittedStock = (int) $validated['current_stock'];

        if (! isset($validated['original_stock'])) {
            return $submittedStock;
        }

        $originalStock = (int) $validated['original_stock'];

        if ($submittedStock === $originalStock) {
            return $liveStock;
        }

        if ($liveStock !== $originalStock) {
            throw ValidationException::withMessages([
                'current_stock' => "Stock changed from {$originalStock} to {$liveStock} while you were editing (a sale or adjustment was saved). Check the new number and save again.",
            ]);
        }

        return $submittedStock;
    }

    public function destroy(Product $product): RedirectResponse
    {
        $user = Auth::user();
        $name = $product->name;
        $id = $product->id;
        $sku = $product->sku;

        DB::transaction(function () use ($product, $id, $sku): void {
            // Free the SKU so a new product can reuse it; the deleted row keeps a tagged copy.
            $product->update(['sku' => "{$sku}-DELETED-{$id}"]);
            $product->delete();
        });

        ActivityLog::record(
            action: 'product_deleted',
            entityType: 'Product',
            entityId: $id,
            description: "Product '{$name}' (SKU: {$sku}, ID: {$id}) soft deleted by {$user->name}."
        );

        return redirect()->route('products.index')
            ->with('success', "Product '{$name}' deleted successfully.");
    }
}
