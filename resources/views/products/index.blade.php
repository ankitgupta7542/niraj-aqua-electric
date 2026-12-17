@extends('layouts.app', [
    'title' => 'All Products',
    'pageHeading' => 'All Products',
])

@section('content')
@php
    $activeFilterCount = collect([$categoryId, $stockStatus, $brand, $isAdmin ? $status : null])->filter()->count();
@endphp
<div class="space-y-4">
    <!-- Search & Filters -->
    <form action="{{ route('products.index') }}" method="GET" class="bg-white rounded-xl p-3 sm:p-4 border border-slate-200 space-y-3">
        <div class="flex gap-2">
            <input type="search" name="search" value="{{ $search }}"
                placeholder="Search name, brand, SKU, model..."
                class="flex-1 min-w-0 px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 placeholder:text-slate-400">
            <button type="submit" class="px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition shrink-0">
                Search
            </button>
        </div>

        <details class="group" {{ $activeFilterCount > 0 ? 'open' : '' }}>
            <summary class="list-none cursor-pointer select-none inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">
                <svg class="w-4 h-4 transition group-open:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                Filters &amp; sort
                @if($activeFilterCount > 0)
                    <span class="px-1.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[11px] font-semibold">{{ $activeFilterCount }}</span>
                @endif
            </summary>

            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-2 sm:gap-3 pt-3">
                <select name="category_id" onchange="this.form.submit()" aria-label="Category"
                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
                    <option value="">All categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>

                <select name="stock_status" onchange="this.form.submit()" aria-label="Stock status"
                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
                    <option value="">All stock levels</option>
                    <option value="in_stock" @selected($stockStatus === 'in_stock')>In stock</option>
                    <option value="low_stock" @selected($stockStatus === 'low_stock')>Low stock</option>
                    <option value="out_of_stock" @selected($stockStatus === 'out_of_stock')>Out of stock</option>
                </select>

                <select name="brand" onchange="this.form.submit()" aria-label="Brand"
                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
                    <option value="">All brands</option>
                    @foreach($brands as $b)
                        <option value="{{ $b }}" @selected($brand === $b)>{{ $b }}</option>
                    @endforeach
                </select>

                <select name="sort" onchange="this.form.submit()" aria-label="Sort by"
                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
                    <option value="newest" @selected($sort === 'newest')>Newest first</option>
                    <option value="updated" @selected($sort === 'updated')>Recently updated</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>Name A–Z</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>Name Z–A</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Price low–high</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Price high–low</option>
                    <option value="stock_asc" @selected($sort === 'stock_asc')>Stock low–high</option>
                    <option value="stock_desc" @selected($sort === 'stock_desc')>Stock high–low</option>
                </select>

                @if($isAdmin)
                    <select name="status" onchange="this.form.submit()" aria-label="Item status"
                        class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
                        <option value="">Active &amp; inactive</option>
                        <option value="active" @selected($status === 'active')>Active only</option>
                        <option value="inactive" @selected($status === 'inactive')>Inactive only</option>
                    </select>
                @endif
            </div>
        </details>

        @if($search || $activeFilterCount > 0)
            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                <span class="text-slate-500 truncate">
                    @if($search) Results for "<span class="font-semibold text-slate-700">{{ $search }}</span>" @else Filtered list @endif
                </span>
                <a href="{{ route('products.index') }}" class="text-blue-600 hover:underline font-semibold shrink-0">Clear all</a>
            </div>
        @endif
    </form>

    <!-- Results Header -->
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            <span class="font-semibold text-slate-900">{{ $products->total() }}</span> product(s)
        </p>
        @if($isAdmin)
            <a href="{{ route('products.create') }}"
                class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Product
            </a>
        @endif
    </div>

    <!-- Desktop table -->
    <div class="hidden lg:block bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Product</th>
                        @if($isAdmin)
                            <th class="py-3 px-4 text-right">Purchase</th>
                        @endif
                        <th class="py-3 px-4 text-right">Selling</th>
                        <th class="py-3 px-4 text-right">Minimum</th>
                        <th class="py-3 px-4 text-center">Stock</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4">
                                <a href="{{ route('products.show', $product) }}" class="font-semibold text-slate-900 hover:text-blue-600 leading-snug">
                                    {{ $product->name }}
                                </a>
                                @if($isAdmin && $product->status !== 'active')
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[10px] font-semibold uppercase">Inactive</span>
                                @endif
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $product->category->name ?? 'General' }}
                                    · <span class="font-mono">{{ $product->sku }}</span>
                                    @if($product->brand) · {{ $product->brand }} @endif
                                </div>
                            </td>
                            @if($isAdmin)
                                <td class="py-3 px-4 text-right font-mono text-slate-500 whitespace-nowrap">{{ $currencySymbol }}{{ number_format($product->purchase_price, 2) }}</td>
                            @endif
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-900 whitespace-nowrap">{{ $currencySymbol }}{{ number_format($product->selling_price, 2) }}</td>
                            <td class="py-3 px-4 text-right font-mono font-semibold text-amber-700 whitespace-nowrap">{{ $currencySymbol }}{{ number_format($product->minimum_selling_price, 2) }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap {{ $product->stock_badge_color }}">
                                    {{ $product->current_stock }} pcs
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('products.show', $product) }}" class="px-2.5 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-md text-xs font-semibold">View</a>
                                @if($isAdmin)
                                    <a href="{{ route('products.edit', $product) }}" class="ml-1 px-2.5 py-1 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-md text-xs font-medium">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? 6 : 5 }}" class="py-12 text-center text-slate-400 text-sm">
                                No products found. Try a different search or clear the filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile / tablet cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 lg:hidden">
        @forelse($products as $product)
            <a href="{{ route('products.show', $product) }}" class="block bg-white rounded-xl border border-slate-200 p-4 space-y-3 active:bg-slate-50">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider truncate">{{ $product->category->name ?? 'General' }}</p>
                        <p class="text-sm font-bold text-slate-900 leading-snug">{{ $product->name }}</p>
                        <p class="text-xs text-slate-500 truncate">
                            <span class="font-mono">{{ $product->sku }}</span>
                            @if($product->brand) · {{ $product->brand }} @endif
                        </p>
                    </div>
                    <span class="shrink-0 inline-flex items-center px-2 py-1 rounded-full text-xs font-bold border {{ $product->stock_badge_color }}">
                        {{ $product->current_stock }} pcs
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div class="bg-blue-50 rounded-lg px-3 py-2">
                        <span class="text-[10px] font-semibold uppercase text-blue-700 block">Selling</span>
                        <span class="text-base font-extrabold text-slate-900 font-mono">{{ $currencySymbol }}{{ number_format($product->selling_price, 2) }}</span>
                    </div>
                    <div class="bg-amber-50 rounded-lg px-3 py-2">
                        <span class="text-[10px] font-semibold uppercase text-amber-700 block">Minimum</span>
                        <span class="text-base font-extrabold text-amber-800 font-mono">{{ $currencySymbol }}{{ number_format($product->minimum_selling_price, 2) }}</span>
                    </div>
                </div>

                @if($isAdmin && $product->status !== 'active')
                    <p class="text-[11px] font-semibold text-slate-500 uppercase">Inactive · hidden from staff</p>
                @endif
            </a>
        @empty
            <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
                No products found. Try a different search or clear the filters.
            </div>
        @endforelse
    </div>

    <div>
        {{ $products->links() }}
    </div>
</div>
@endsection
