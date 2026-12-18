<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isAdmin = $user->isAdmin();

        // High level stats
        $totalProducts = Product::when(! $isAdmin, fn ($q) => $q->active())->count();
        $totalStock = Product::when(! $isAdmin, fn ($q) => $q->active())->sum('current_stock');
        $lowStockCount = Product::when(! $isAdmin, fn ($q) => $q->active())
            ->where('current_stock', '>', 0)
            ->whereColumn('current_stock', '<=', 'low_stock_threshold')
            ->count();
        $outOfStockCount = Product::when(! $isAdmin, fn ($q) => $q->active())
            ->where('current_stock', '<=', 0)
            ->count();
        $totalCategories = Category::active()->count();

        // Admin-only financial metrics
        $inventoryPurchaseValue = 0;
        if ($isAdmin) {
            $inventoryPurchaseValue = Product::select(DB::raw('SUM(purchase_price * current_stock) as total_value'))
                ->value('total_value') ?? 0;
        }

        // Low stock products alert list
        $lowStockProducts = Product::with('category')
            ->when(! $isAdmin, fn ($q) => $q->active())
            ->whereColumn('current_stock', '<=', 'low_stock_threshold')
            ->orderBy('current_stock', 'asc')
            ->take(6)
            ->get();

        // Recent stock activities
        $recentStockChanges = StockHistory::with(['product', 'user'])
            ->when(! $isAdmin, fn ($q) => $q->whereHas('product', fn ($product) => $product->active()))
            ->latest()
            ->take(6)
            ->get();

        // Recently added products
        $recentlyAdded = Product::with('category')
            ->when(! $isAdmin, fn ($q) => $q->active())
            ->latest()
            ->take(6)
            ->get();

        $currencySymbol = Setting::get('currency_symbol', '₹');

        return view('dashboard.index', compact(
            'totalProducts',
            'totalStock',
            'lowStockCount',
            'outOfStockCount',
            'totalCategories',
            'inventoryPurchaseValue',
            'lowStockProducts',
            'recentStockChanges',
            'recentlyAdded',
            'currencySymbol',
            'isAdmin'
        ));
    }
}
