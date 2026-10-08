@extends('layouts.app', [
    'title' => 'Dashboard',
    'pageHeading' => 'Dashboard & Price Register',
    'pageSubheading' => 'Store overview, rapid product lookup and inventory status.'
])

@section('content')
<div class="space-y-6">
    <!-- Prominent Quick Search Hero (Core requirement for storekeepers) -->
    <div class="bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-700 rounded-2xl p-6 sm:p-8 text-white shadow-sm">
        <div class="max-w-3xl">
            <h2 class="text-xl sm:text-2xl font-bold tracking-tight mb-2">
                Quick Product & Price Lookup
            </h2>
            <p class="text-blue-100 text-xs sm:text-sm mb-5">
                Instant search across all products, wires, switches, bulbs, RO filters, brands, SKUs or models without needing to select a category.
            </p>
            <form action="{{ route('products.index') }}" method="GET" class="relative">
                <div class="relative flex items-center">
                    <input type="text" name="search" autofocus
                        placeholder="Type product name, brand, SKU (e.g. Polycab, Philips, Kent, 1.5, MCB)..."
                        class="w-full pl-12 pr-28 py-3.5 sm:py-4 bg-white text-slate-900 rounded-xl shadow-lg border-0 text-sm sm:text-base font-medium focus:ring-4 focus:ring-blue-300 focus:outline-none placeholder:text-slate-400 placeholder:font-normal">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <button type="submit"
                        class="absolute right-2 top-2 bottom-2 px-5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition flex items-center gap-1.5 shadow-sm">
                        <span>Search</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-{{ $isAdmin ? '6' : '5' }} gap-4">
        <!-- Total Products -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider">Total Items</span>
                <span class="p-1.5 bg-blue-50 text-blue-600 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
            </div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($totalProducts) }}</div>
            <a href="{{ route('products.index') }}" class="text-[11px] font-medium text-blue-600 hover:underline mt-1 inline-block">View all products →</a>
        </div>

        <!-- Total Stock Units -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider">Stock Units</span>
                <span class="p-1.5 bg-indigo-50 text-indigo-600 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                </span>
            </div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($totalStock) }} <span class="text-xs font-normal text-slate-500">pcs</span></div>
            <a href="{{ route('inventory.stock') }}" class="text-[11px] font-medium text-indigo-600 hover:underline mt-1 inline-block">Inventory levels →</a>
        </div>

        <!-- Low Stock -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-amber-200 shadow-xs bg-amber-50/20">
            <div class="flex items-center justify-between text-amber-700 mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider">Low Stock</span>
                <span class="p-1.5 bg-amber-100 text-amber-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </span>
            </div>
            <div class="text-2xl font-bold text-amber-900">{{ number_format($lowStockCount) }}</div>
            <a href="{{ route('products.index', ['stock_status' => 'low_stock']) }}" class="text-[11px] font-medium text-amber-700 hover:underline mt-1 inline-block">Filter low stock →</a>
        </div>

        <!-- Out of Stock -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-red-200 shadow-xs bg-red-50/20">
            <div class="flex items-center justify-between text-red-700 mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider">Out of Stock</span>
                <span class="p-1.5 bg-red-100 text-red-700 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                </span>
            </div>
            <div class="text-2xl font-bold text-red-900">{{ number_format($outOfStockCount) }}</div>
            <a href="{{ route('products.index', ['stock_status' => 'out_of_stock']) }}" class="text-[11px] font-medium text-red-700 hover:underline mt-1 inline-block">Filter out of stock →</a>
        </div>

        <!-- Categories -->
        <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between text-slate-500 mb-2">
                <span class="text-xs font-semibold uppercase tracking-wider">Categories</span>
                <span class="p-1.5 bg-slate-100 text-slate-600 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                </span>
            </div>
            <div class="text-2xl font-bold text-slate-900">{{ number_format($totalCategories) }}</div>
            <span class="text-[11px] text-slate-400 mt-1 inline-block">Active categories</span>
        </div>

        @if($isAdmin)
            <!-- Inventory Value (Admin ONLY - Hidden from Storekeepers) -->
            <div class="bg-white p-4 sm:p-5 rounded-xl border border-emerald-200 shadow-xs bg-emerald-50/20 col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between text-emerald-800 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Stock Value</span>
                    <span class="p-1.5 bg-emerald-100 text-emerald-700 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="text-xl font-bold text-emerald-950 truncate" title="{{ $currencySymbol }}{{ number_format($inventoryPurchaseValue, 2) }}">
                    {{ $currencySymbol }}{{ number_format($inventoryPurchaseValue, 0) }}
                </div>
                <span class="text-[11px] text-emerald-700 font-medium mt-1 inline-block">Purchase cost base</span>
            </div>
        @endif
    </div>

    <!-- Quick Sections Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Low & Out of Stock Alerts -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <h3 class="text-sm font-semibold text-slate-900">Low Stock Attention List</h3>
                </div>
                <a href="{{ route('products.index', ['stock_status' => 'low_stock']) }}" class="text-xs text-blue-600 hover:underline font-medium">
                    View all ({{ $lowStockCount + $outOfStockCount }})
                </a>
            </div>
            <div class="divide-y divide-slate-100 flex-1">
                @forelse($lowStockProducts as $item)
                    <div class="p-4 flex items-center justify-between hover:bg-slate-50 transition">
                        <div class="flex items-center gap-3 min-w-0 pr-3">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                                @if($item->primary_image_url)
                                    <img src="{{ $item->primary_image_url }}" alt="{{ $item->name }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                @endif
                            </div>
                            <div class="truncate">
                                <a href="{{ route('products.show', $item) }}" class="text-xs sm:text-sm font-semibold text-slate-900 hover:text-blue-600 truncate block">
                                    {{ $item->name }}
                                </a>
                                <p class="text-[11px] text-slate-500">
                                    SKU: <span class="font-mono text-slate-700">{{ $item->sku }}</span> · {{ $item->category->name ?? 'General' }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $item->current_stock <= 0 ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $item->current_stock }} pcs left
                                </span>
                                <div class="text-[11px] text-slate-400 mt-0.5">Threshold: {{ $item->low_stock_threshold }}</div>
                            </div>
                            <a href="{{ route('products.show', $item) }}" class="p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="View Details">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400 text-xs">
                        No low stock items currently. All products are adequately stocked!
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Recent Stock History / Movements -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden flex flex-col">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                    <h3 class="text-sm font-semibold text-slate-900">Recent Stock Adjustments</h3>
                </div>
                <a href="{{ route('inventory.history') }}" class="text-xs text-blue-600 hover:underline font-medium">
                    Full history →
                </a>
            </div>
            <div class="divide-y divide-slate-100 flex-1">
                @forelse($recentStockChanges as $history)
                    <div class="p-4 flex items-center justify-between hover:bg-slate-50 transition">
                        <div class="min-w-0 pr-3">
                            <p class="text-xs sm:text-sm font-semibold text-slate-900 truncate">
                                {{ $history->product->name ?? 'Deleted Product' }}
                            </p>
                            <p class="text-[11px] text-slate-500 truncate">
                                By <span class="font-medium text-slate-700">{{ $history->user->name ?? 'System' }}</span> ·
                                <span class="text-slate-400">{{ $history->created_at->diffForHumans() }}</span> ·
                                <span class="italic text-slate-600">{{ $history->reason ?? $history->type }}</span>
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $history->quantity_changed > 0 ? 'bg-emerald-100 text-emerald-800' : ($history->quantity_changed < 0 ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-800') }}">
                                {{ $history->quantity_changed > 0 ? '+' : '' }}{{ $history->quantity_changed }} pcs
                            </span>
                            <div class="text-[11px] text-slate-400 mt-0.5">Now: {{ $history->new_quantity }} pcs</div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400 text-xs">
                        No recent stock adjustments recorded.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

