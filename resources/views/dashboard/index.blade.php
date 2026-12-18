@extends('layouts.app', [
    'title' => 'Dashboard',
    'pageHeading' => 'Dashboard',
])

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Quick Search -->
    <div class="bg-blue-600 rounded-xl p-4 sm:p-6 text-white">
        <div class="flex items-start justify-between gap-3">
            <h2 class="text-base sm:text-xl font-bold mb-1">Quick Product &amp; Price Lookup</h2>
            <a href="{{ route('bills.create') }}"
                class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 bg-white text-blue-700 hover:bg-blue-50 font-bold rounded-lg text-xs sm:text-sm shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New Bill
            </a>
        </div>
        <p class="text-blue-100 text-xs sm:text-sm mb-3 sm:mb-4">Search any product by name, brand, model or SKU.</p>
        <form action="{{ route('products.index') }}" method="GET" class="flex gap-2">
            <input type="search" name="search"
                placeholder="e.g. Polycab 1.5, Philips 9W, Kent RO"
                class="flex-1 min-w-0 px-3 sm:px-4 py-2.5 sm:py-3 bg-white text-slate-900 rounded-lg text-sm sm:text-base focus:ring-4 focus:ring-blue-300 focus:outline-none placeholder:text-slate-400">
            <button type="submit"
                class="px-4 sm:px-6 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg text-sm transition shrink-0">
                Search
            </button>
        </form>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4 {{ $isAdmin ? 'xl:grid-cols-6' : 'xl:grid-cols-5' }}">
        <a href="{{ route('products.index') }}" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-blue-300 transition">
            <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-slate-500">Total Items</span>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalProducts) }}</div>
        </a>

        <a href="{{ route('inventory.stock') }}" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-blue-300 transition">
            <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-slate-500">Stock Units</span>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalStock) }} <span class="text-xs font-normal text-slate-500">pcs</span></div>
        </a>

        <a href="{{ route('products.index', ['stock_status' => 'low_stock']) }}" class="bg-amber-50 p-4 rounded-xl border border-amber-200 hover:border-amber-400 transition">
            <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-amber-700">Low Stock</span>
            <div class="text-2xl font-bold text-amber-900 mt-1">{{ number_format($lowStockCount) }}</div>
        </a>

        <a href="{{ route('products.index', ['stock_status' => 'out_of_stock']) }}" class="bg-red-50 p-4 rounded-xl border border-red-200 hover:border-red-400 transition">
            <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-red-700">Out of Stock</span>
            <div class="text-2xl font-bold text-red-900 mt-1">{{ number_format($outOfStockCount) }}</div>
        </a>

        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-slate-500">Categories</span>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalCategories) }}</div>
        </div>

        @if($isAdmin)
            <!-- Inventory Value (Admin only) -->
            <div class="bg-emerald-50 p-4 rounded-xl border border-emerald-200 min-w-0">
                <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-emerald-800">Stock Value</span>
                <div class="text-xl sm:text-2xl font-bold text-emerald-950 mt-1 truncate" title="{{ $currencySymbol }}{{ number_format($inventoryPurchaseValue, 2) }}">
                    {{ $currencySymbol }}{{ number_format($inventoryPurchaseValue, 0) }}
                </div>
                <span class="text-[11px] text-emerald-700">Purchase cost base</span>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
        <!-- Low & Out of Stock -->
        <section class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-900">Needs Restocking</h3>
                <a href="{{ route('inventory.stock') }}" class="text-xs text-blue-600 hover:underline font-medium shrink-0">
                    View all ({{ $lowStockCount + $outOfStockCount }})
                </a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($lowStockProducts as $item)
                    <a href="{{ route('products.show', $item) }}" class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 transition">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate">{{ $item->name }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $item->category->name ?? 'General' }} · <span class="font-mono">{{ $item->sku }}</span></p>
                        </div>
                        <span class="shrink-0 inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $item->current_stock <= 0 ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $item->current_stock }} left
                        </span>
                    </a>
                @empty
                    <p class="p-6 text-center text-slate-400 text-sm">All products are well stocked.</p>
                @endforelse
            </div>
        </section>

        <!-- Recent Stock Movements -->
        <section class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-900">Recent Stock Changes</h3>
                <a href="{{ route('inventory.history') }}" class="text-xs text-blue-600 hover:underline font-medium shrink-0">Full history</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentStockChanges as $history)
                    <div class="px-4 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 truncate">{{ $history->product->name ?? 'Deleted Product' }}</p>
                            <p class="text-xs text-slate-500 truncate">
                                {{ $history->user->name ?? 'System' }} · {{ $history->created_at->diffForHumans() }}
                                @if($history->reason)
                                    · <span class="italic">{{ $history->reason }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-semibold {{ $history->quantity_changed > 0 ? 'bg-emerald-100 text-emerald-800' : ($history->quantity_changed < 0 ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-800') }}">
                                {{ $history->quantity_changed > 0 ? '+' : '' }}{{ $history->quantity_changed }}
                            </span>
                            <div class="text-[11px] text-slate-400 mt-0.5">Now {{ $history->new_quantity }}</div>
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-center text-slate-400 text-sm">No stock changes yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
