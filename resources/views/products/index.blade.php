@extends('layouts.app', [
    'title' => 'All Products',
    'pageHeading' => 'All Products Register',
    'pageSubheading' => 'Universal price list and live stock register across all store categories.'
])

@section('content')
<div class="space-y-6">
    <!-- Search & Filter Control Bar -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs space-y-4">
        <!-- Large Prominent Search Box -->
        <form action="{{ route('products.index') }}" method="GET" class="space-y-4">
            <div class="relative">
                <input type="text" name="search"
                    placeholder="Search product, brand, SKU, model (e.g. Polycab, Philips, Taparia, 1.5, RO membrane)..."
                    value="{{ $search }}"
                    class="w-full pl-12 pr-28 py-3.5 bg-slate-50 border border-slate-300 rounded-xl text-sm sm:text-base text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-blue-600 transition placeholder:text-slate-400">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <button type="submit"
                    class="absolute right-2 top-2 bottom-2 px-5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
                    Search
                </button>
            </div>

            <!-- Filter Controls Row -->
            <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 pt-1">
                <!-- Category Filter -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Category</label>
                    <select name="category_id" onchange="this.form.submit()"
                        class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Stock Status Filter -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Stock Status</label>
                    <select name="stock_status" onchange="this.form.submit()"
                        class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="">All Stock Levels</option>
                        <option value="in_stock" {{ $stockStatus === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                        <option value="low_stock" {{ $stockStatus === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out_of_stock" {{ $stockStatus === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>

                <!-- Brand Filter -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Brand</label>
                    <select name="brand" onchange="this.form.submit()"
                        class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="">All Brands</option>
                        @foreach($brands as $b)
                            <option value="{{ $b }}" {{ $brand === $b ? 'selected' : '' }}>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Sort Order -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Sort By</label>
                    <select name="sort" onchange="this.form.submit()"
                        class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Recently Added</option>
                        <option value="updated" {{ $sort === 'updated' ? 'selected' : '' }}>Recently Updated</option>
                        <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Name: A to Z</option>
                        <option value="name_desc" {{ $sort === 'name_desc' ? 'selected' : '' }}>Name: Z to A</option>
                        <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                        <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                        <option value="stock_asc" {{ $sort === 'stock_asc' ? 'selected' : '' }}>Stock: Low to High</option>
                        <option value="stock_desc" {{ $sort === 'stock_desc' ? 'selected' : '' }}>Stock: High to Low</option>
                    </select>
                </div>

                @if($isAdmin)
                    <!-- Active Status (Admin only) -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Item Status</label>
                        <select name="status" onchange="this.form.submit()"
                            class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                            <option value="">All Statuses</option>
                            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active Only</option>
                            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
                        </select>
                    </div>
                @endif
            </div>

            <!-- Active Filter Badges & Reset -->
            @if($search || $categoryId || $stockStatus || $brand || ($isAdmin && $status))
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs">
                    <span class="text-slate-500 font-medium">Active filters:</span>
                    @if($search)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200">
                            Search: "{{ $search }}"
                        </span>
                    @endif
                    @if($categoryId)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-slate-100 text-slate-700">
                            Category: {{ $categories->firstWhere('id', $categoryId)->name ?? $categoryId }}
                        </span>
                    @endif
                    @if($stockStatus)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 capitalize">
                            Stock: {{ str_replace('_', ' ', $stockStatus) }}
                        </span>
                    @endif
                    @if($brand)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-slate-100 text-slate-700">
                            Brand: {{ $brand }}
                        </span>
                    @endif
                    <a href="{{ route('products.index') }}" class="text-blue-600 hover:text-blue-800 font-semibold underline ml-2">
                        Clear all filters
                    </a>
                </div>
            @endif
        </form>
    </div>

    <!-- Results Header -->
    <div class="flex items-center justify-between">
        <p class="text-xs sm:text-sm text-slate-500">
            Showing <span class="font-semibold text-slate-900">{{ $products->total() }}</span> product(s)
        </p>
        @if($isAdmin)
            <a href="{{ route('products.create') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-xs sm:text-sm transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add New Product</span>
            </a>
        @endif
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-3 px-4 w-16">Image</th>
                        <th class="py-3 px-4">Product Details</th>
                        <th class="py-3 px-4">Category</th>
                        @if($isAdmin)
                            <th class="py-3 px-4 text-right">Purchase</th>
                        @endif
                        <th class="py-3 px-4 text-right">Selling Price</th>
                        <th class="py-3 px-4 text-right">Min Price</th>
                        <th class="py-3 px-4 text-center">Stock</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($products as $product)
                        <tr class="hover:bg-blue-50/30 transition group">
                            <!-- Image -->
                            <td class="py-3 px-4">
                                <a href="{{ route('products.show', $product) }}" class="block w-12 h-12 rounded-lg bg-slate-100 border border-slate-200 overflow-hidden shrink-0 group-hover:border-blue-400 transition">
                                    @if($product->primary_image_url)
                                        <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif
                                </a>
                            </td>

                            <!-- Product Info -->
                            <td class="py-3 px-4 max-w-xs">
                                <a href="{{ route('products.show', $product) }}" class="font-semibold text-slate-900 group-hover:text-blue-600 transition block leading-snug">
                                    {{ $product->name }}
                                </a>
                                <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                                    <span>SKU: <code class="font-mono text-slate-700 bg-slate-100 px-1 py-0.5 rounded text-[11px]">{{ $product->sku }}</code></span>
                                    @if($product->brand)
                                        <span>· {{ $product->brand }}</span>
                                    @endif
                                    @if($product->model_number)
                                        <span>· {{ $product->model_number }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Category -->
                            <td class="py-3 px-4 text-xs font-medium text-slate-600">
                                <span class="inline-block px-2 py-1 bg-slate-100 rounded-md">
                                    {{ $product->category->name ?? 'General' }}
                                </span>
                            </td>

                            @if($isAdmin)
                                <!-- Purchase Price (Admin Only) -->
                                <td class="py-3 px-4 text-right text-xs font-medium text-slate-500 font-mono">
                                    {{ $currencySymbol }}{{ number_format($product->purchase_price, 2) }}
                                </td>
                            @endif

                            <!-- Selling Price -->
                            <td class="py-3 px-4 text-right font-bold text-slate-900 text-sm font-mono">
                                {{ $currencySymbol }}{{ number_format($product->selling_price, 2) }}
                            </td>

                            <!-- Minimum Selling Price -->
                            <td class="py-3 px-4 text-right font-semibold text-amber-700 text-sm font-mono" title="Lowest bargaining price">
                                {{ $currencySymbol }}{{ number_format($product->minimum_selling_price, 2) }}
                            </td>

                            <!-- Stock Indicator -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $product->stock_badge_color }}">
                                    {{ $product->current_stock }} pcs
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $product->stock_status_label }}</div>
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium {{ $product->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($product->status) }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('products.show', $product) }}"
                                        class="px-2.5 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-md text-xs font-semibold transition"
                                        title="View Details & Stock History">
                                        View
                                    </a>

                                    @if($isAdmin)
                                        <a href="{{ route('products.edit', $product) }}"
                                            class="px-2.5 py-1 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-md text-xs font-medium transition"
                                            title="Edit Product">
                                            Edit
                                        </a>

                                        <form action="{{ route('products.destroy', $product) }}" method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this product? It will be soft-deleted and can be restored if needed.');"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-2 py-1 bg-red-50 text-red-600 hover:bg-red-100 rounded-md text-xs font-medium transition"
                                                title="Delete Product">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isAdmin ? '9' : '8' }}" class="py-12 text-center text-slate-400 text-sm">
                                <p class="text-base font-medium text-slate-600 mb-1">No products found</p>
                                <p class="text-xs">Try adjusting your search keywords or clear active filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Mobile Card View (Optimized for storekeepers on mobile / tablet) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 md:hidden">
        @forelse($products as $product)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                <div class="flex items-start gap-3">
                    <a href="{{ route('products.show', $product) }}" class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0">
                        @if($product->primary_image_url)
                            <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-slate-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                        @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wider block">
                            {{ $product->category->name ?? 'General' }}
                        </span>
                        <a href="{{ route('products.show', $product) }}" class="text-sm font-bold text-slate-900 leading-tight block">
                            {{ $product->name }}
                        </a>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">SKU: {{ $product->sku }}</p>
                    </div>
                </div>

                <!-- Price & Stock Box -->
                <div class="bg-slate-50 rounded-xl p-3 grid grid-cols-2 gap-2 border border-slate-100">
                    <div>
                        <span class="text-[10px] font-semibold uppercase text-slate-500 block">Selling Price</span>
                        <span class="text-base font-extrabold text-slate-900 font-mono">
                            {{ $currencySymbol }}{{ number_format($product->selling_price, 2) }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[10px] font-semibold uppercase text-amber-700 block">Min / Bargain</span>
                        <span class="text-base font-extrabold text-amber-700 font-mono">
                            {{ $currencySymbol }}{{ number_format($product->minimum_selling_price, 2) }}
                        </span>
                    </div>
                </div>

                <!-- Stock & Actions Row -->
                <div class="flex items-center justify-between pt-1">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $product->stock_badge_color }}">
                        {{ $product->current_stock }} in stock ({{ $product->stock_status_label }})
                    </span>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('products.show', $product) }}"
                            class="px-3 py-1.5 bg-blue-600 text-white rounded-lg text-xs font-semibold shadow-xs">
                            View
                        </a>
                        @if($isAdmin)
                            <a href="{{ route('products.edit', $product) }}"
                                class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-xs font-medium">
                                Edit
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-xl p-8 text-center text-slate-400 text-sm">
                No products found matching your search.
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-2">
        {{ $products->links() }}
    </div>
</div>
@endsection

