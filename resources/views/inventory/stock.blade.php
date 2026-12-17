@extends('layouts.app', [
    'title' => 'Stock Levels',
    'pageHeading' => 'Stock Levels',
])

@section('content')
@php
    $canAdjust = $isAdmin || $allowStorekeeperAdjust;
@endphp
<div class="space-y-4">
    <!-- Filters -->
    <form action="{{ route('inventory.stock') }}" method="GET" class="bg-white rounded-xl p-3 sm:p-4 border border-slate-200 grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search product, SKU..."
            class="col-span-2 w-full px-3 py-2 text-sm bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-600 focus:bg-white">

        <select name="category_id" onchange="this.form.submit()" aria-label="Category"
            class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
            <option value="">All categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected($categoryId == $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>

        <select name="stock_status" onchange="this.form.submit()" aria-label="Stock status"
            class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-700 focus:ring-1 focus:ring-blue-600">
            <option value="">All levels</option>
            <option value="in_stock" @selected($stockStatus === 'in_stock')>In stock</option>
            <option value="low_stock" @selected($stockStatus === 'low_stock')>Low stock</option>
            <option value="out_of_stock" @selected($stockStatus === 'out_of_stock')>Out of stock</option>
        </select>
    </form>

    @if(! $canAdjust)
        <p class="text-xs text-slate-500 bg-slate-100 rounded-lg px-3 py-2">Stock changes by staff are turned off by the owner.</p>
    @endif

    <!-- Stock list -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="hidden md:grid grid-cols-12 gap-3 px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
            <div class="col-span-6">Product</div>
            <div class="col-span-2 text-center">Stock</div>
            <div class="col-span-2 text-center">Alert at</div>
            <div class="col-span-2 text-right">Action</div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($products as $product)
                <div class="px-4 py-3 grid grid-cols-12 gap-x-3 gap-y-2 items-center">
                    <div class="col-span-8 md:col-span-6 min-w-0">
                        <a href="{{ route('products.show', $product) }}" class="font-semibold text-sm text-slate-900 hover:text-blue-600 leading-snug">
                            {{ $product->name }}
                        </a>
                        <p class="text-xs text-slate-500 truncate">{{ $product->category->name ?? 'General' }} · <span class="font-mono">{{ $product->sku }}</span></p>
                    </div>

                    <div class="col-span-4 md:col-span-2 text-right md:text-center">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border whitespace-nowrap {{ $product->stock_badge_color }}">
                            {{ $product->current_stock }} pcs
                        </span>
                        <span class="block text-[11px] text-slate-400 md:hidden mt-0.5">alert at {{ $product->low_stock_threshold }}</span>
                    </div>

                    <div class="hidden md:block md:col-span-2 text-center text-sm text-slate-500 font-mono">
                        {{ $product->low_stock_threshold }}
                    </div>

                    <div class="col-span-12 md:col-span-2 md:text-right">
                        @if($canAdjust)
                            <button type="button"
                                onclick="openAdjustModal({{ $product->id }}, @js($product->name), {{ $product->current_stock }})"
                                class="w-full md:w-auto px-3 py-2 md:py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg text-sm md:text-xs font-semibold transition">
                                Update Stock
                            </button>
                        @else
                            <a href="{{ route('products.show', $product) }}"
                                class="block md:inline-block text-center px-3 py-2 md:py-1.5 bg-slate-100 text-slate-700 rounded-lg text-sm md:text-xs font-medium">
                                View
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="py-12 text-center text-slate-400 text-sm">No products match these filters.</p>
            @endforelse
        </div>
    </div>

    <div>
        {{ $products->links() }}
    </div>
</div>

@if($canAdjust)
    <!-- Stock Update Modal -->
    <div id="adjust-modal" class="fixed inset-0 z-50 bg-slate-900/60 hidden items-end sm:items-center justify-center sm:p-4" onclick="if (event.target === this) closeAdjustModal()">
        <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900">Update Stock</h3>
                    <p id="modal-product-name" class="text-sm text-slate-700 mt-0.5 break-words"></p>
                    <p class="text-xs text-slate-500">Current: <span id="modal-current-stock" class="font-bold font-mono"></span> pcs</p>
                </div>
                <button type="button" onclick="closeAdjustModal()" aria-label="Close" class="p-1 text-slate-400 hover:text-slate-600 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('inventory.stock.adjust') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="product_id" id="modal-product-id">

                <div>
                    <label for="modal-type" class="block text-xs font-semibold text-slate-700 mb-1">Action</label>
                    <select id="modal-type" name="type" required
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600">
                        <option value="Stock Added">Add stock (+)</option>
                        <option value="Stock Removed">Remove stock (−)</option>
                        <option value="Manual Adjustment">Set exact count (=)</option>
                    </select>
                </div>

                <div>
                    <label for="modal-quantity" class="block text-xs font-semibold text-slate-700 mb-1">Quantity</label>
                    <input id="modal-quantity" type="number" inputmode="numeric" name="quantity" min="0" required placeholder="Units"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600">
                </div>

                <div>
                    <label for="modal-reason" class="block text-xs font-semibold text-slate-700 mb-1">Reason</label>
                    <input id="modal-reason" type="text" name="reason" required maxlength="255" placeholder="e.g. New delivery, Sold, Damaged"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="button" onclick="closeAdjustModal()"
                        class="flex-1 sm:flex-none px-4 py-2.5 border border-slate-300 text-slate-700 rounded-lg text-sm hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="submit"
                        class="flex-1 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAdjustModal(id, name, stock) {
            document.getElementById('modal-product-id').value = id;
            document.getElementById('modal-product-name').textContent = name;
            document.getElementById('modal-current-stock').textContent = stock;
            const modal = document.getElementById('adjust-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.getElementById('modal-quantity').focus();
        }

        function closeAdjustModal() {
            const modal = document.getElementById('adjust-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
@endif
@endsection
