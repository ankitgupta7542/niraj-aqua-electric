@extends('layouts.app', [
    'title' => 'Stock Levels',
    'pageHeading' => 'Inventory Stock Levels',
    'pageSubheading' => 'Current inventory balances, reorder thresholds and live stock adjustments.'
])

@section('content')
<div class="space-y-6">
    <!-- Filter bar -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs space-y-4">
        <form action="{{ route('inventory.stock') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="relative sm:col-span-1">
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Search product, SKU..."
                    class="w-full pl-9 pr-3 py-2 text-sm bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-600 focus:bg-white">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
            </div>

            <div>
                <select name="category_id" onchange="this.form.submit()"
                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-3 text-slate-700 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="stock_status" onchange="this.form.submit()"
                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2 px-3 text-slate-700 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Stock Levels</option>
                    <option value="in_stock" {{ $stockStatus === 'in_stock' ? 'selected' : '' }}>In Stock Only</option>
                    <option value="low_stock" {{ $stockStatus === 'low_stock' ? 'selected' : '' }}>Low Stock Alerts</option>
                    <option value="out_of_stock" {{ $stockStatus === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Stock Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[11px] font-bold">
                        <th class="py-3 px-4">Product</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4 text-center">Current Stock</th>
                        <th class="py-3 px-4 text-center">Alert Threshold</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Quick Stock Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 max-w-xs">
                                <a href="{{ route('products.show', $product) }}" class="font-bold text-slate-900 hover:text-blue-600 block">
                                    {{ $product->name }}
                                </a>
                                <span class="text-xs text-slate-500 font-mono">SKU: {{ $product->sku }}</span>
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-600">
                                {{ $product->category->name ?? 'General' }}
                            </td>
                            <td class="py-3 px-4 text-center font-mono font-extrabold text-base text-slate-900">
                                {{ $product->current_stock }} pcs
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-xs text-slate-500">
                                {{ $product->low_stock_threshold }} pcs
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $product->stock_badge_color }}">
                                    {{ $product->stock_status_label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                @if($isAdmin || $allowStorekeeperAdjust)
                                    <button type="button" onclick="openAdjustModal({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->current_stock }})"
                                        class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg text-xs font-semibold transition">
                                        Adjust Stock
                                    </button>
                                @else
                                    <a href="{{ route('products.show', $product) }}"
                                        class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-lg text-xs font-medium">
                                        View
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                                No products found matching your filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $products->links() }}
    </div>
</div>

<!-- Stock Adjustment Modal -->
<div id="adjust-modal" class="fixed inset-0 z-50 bg-slate-900/60 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4 border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900">Adjust Stock</h3>
            <button type="button" onclick="closeAdjustModal()" class="text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('inventory.stock.adjust') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="product_id" id="modal-product-id">

            <div>
                <span class="text-xs text-slate-500 block">Product</span>
                <p id="modal-product-name" class="text-sm font-bold text-slate-900"></p>
                <p class="text-xs text-slate-600 mt-0.5">Current Stock: <span id="modal-current-stock" class="font-bold font-mono"></span> pcs</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Adjustment Action <span class="text-red-500">*</span></label>
                <select name="type" required
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600">
                    <option value="Stock Added">Add Stock (+)</option>
                    <option value="Stock Removed">Remove Stock (-)</option>
                    <option value="Manual Adjustment">Set New Exact Balance (=)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Quantity <span class="text-red-500">*</span></label>
                <input type="number" name="quantity" min="1" required placeholder="Units"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason / Note <span class="text-red-500">*</span></label>
                <input type="text" name="reason" required placeholder="e.g. Stock shipment received, Retail sale, Breakage"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeAdjustModal()"
                    class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm hover:bg-slate-50">
                    Cancel
                </button>
                <button type="submit"
                    class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm">
                    Confirm Stock Update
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
        document.getElementById('adjust-modal').classList.remove('hidden');
    }

    function closeAdjustModal() {
        document.getElementById('adjust-modal').classList.add('hidden');
    }
</script>
@endsection

