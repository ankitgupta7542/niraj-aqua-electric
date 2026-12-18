<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustStockRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockController extends Controller
{
    /**
     * Display current stock status of products.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        $search = $request->query('search');
        $categoryId = $request->query('category_id');
        $stockStatus = $request->query('stock_status');

        $query = Product::with('category')
            ->when(! $isAdmin, fn ($q) => $q->active())
            ->search($search)
            ->filter([
                'category_id' => $categoryId,
                'stock_status' => $stockStatus,
            ])
            ->orderBy('current_stock', 'asc');

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::active()->orderBy('name')->get();
        $currencySymbol = Setting::get('currency_symbol', '₹');
        $allowStorekeeperAdjust = Setting::get('allow_storekeeper_adjust_stock', '1') === '1';

        return view('inventory.stock', compact(
            'products',
            'categories',
            'search',
            'categoryId',
            'stockStatus',
            'currencySymbol',
            'isAdmin',
            'allowStorekeeperAdjust'
        ));
    }

    /**
     * Handle stock adjustment.
     */
    public function adjust(AdjustStockRequest $request): RedirectResponse
    {
        $user = Auth::user();

        // Check if storekeeper is allowed to adjust stock
        if (! $user->isAdmin()) {
            $allowed = Setting::get('allow_storekeeper_adjust_stock', '1') === '1';
            if (! $allowed) {
                abort(403, 'Stock adjustments by storekeepers are currently disabled by the administrator.');
            }
        }

        $validated = $request->validated();
        $adjustmentAmount = (int) $validated['quantity'];
        $type = $validated['type'];
        $reason = $validated['reason'];

        if ($type !== 'Manual Adjustment' && $adjustmentAmount <= 0) {
            return back()->withErrors(['quantity' => 'Quantity must be greater than zero.']);
        }

        try {
            return DB::transaction(function () use ($validated, $user, $type, $reason, $adjustmentAmount): RedirectResponse {
                // Lock the row so two people adjusting the same product at once cannot overwrite each other.
                $product = Product::lockForUpdate()->findOrFail($validated['product_id']);

                if (! $user->isAdmin() && $product->status !== 'active') {
                    abort(403, 'This product is inactive. Only the administrator can adjust its stock.');
                }

                $previousQuantity = $product->current_stock;

                if ($type === 'Stock Removed' && $adjustmentAmount > $previousQuantity) {
                    return back()->withErrors(['quantity' => "Cannot remove {$adjustmentAmount} units. Only {$previousQuantity} units available in stock."]);
                }

                $newQuantity = match ($type) {
                    'Stock Added' => $previousQuantity + $adjustmentAmount,
                    'Stock Removed' => $previousQuantity - $adjustmentAmount,
                    default => $adjustmentAmount,
                };
                $quantityChanged = $newQuantity - $previousQuantity;

                $product->update(['current_stock' => $newQuantity]);

                StockHistory::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'previous_quantity' => $previousQuantity,
                    'quantity_changed' => $quantityChanged,
                    'new_quantity' => $newQuantity,
                    'type' => $type,
                    'reason' => $reason,
                ]);

                ActivityLog::record(
                    action: 'stock_adjusted',
                    entityType: 'Product',
                    entityId: $product->id,
                    description: "Stock adjusted for '{$product->name}' by {$user->name}. Type: {$type}, Change: {$quantityChanged}, Stock: {$previousQuantity} -> {$newQuantity}. Reason: {$reason}"
                );

                return back()->with('success', "Stock for '{$product->name}' successfully updated to {$newQuantity} units.");
            });
        } catch (QueryException $e) {
            report($e);

            return back()->withErrors(['error' => 'Stock could not be updated. Please try again.']);
        }
    }

    /**
     * Display stock audit history.
     */
    public function history(Request $request): View
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        $productId = $request->query('product_id');
        $userId = $request->query('user_id');
        $type = $request->query('type');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
        ]);

        $query = StockHistory::with(['product.category', 'user'])
            ->when(! $isAdmin, fn ($q) => $q->whereHas('product', fn ($product) => $product->active()))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', Carbon::parse($fromDate)))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', Carbon::parse($toDate)))
            ->latest();

        $histories = $query->paginate(20)->withQueryString();

        $products = Product::when(! $isAdmin, fn ($q) => $q->active())->orderBy('name')->get(['id', 'name', 'sku']);
        $users = User::orderBy('name')->get(['id', 'name', 'role']);

        return view('inventory.history', compact(
            'histories',
            'products',
            'users',
            'productId',
            'userId',
            'type',
            'fromDate',
            'toDate',
            'isAdmin'
        ));
    }
}
