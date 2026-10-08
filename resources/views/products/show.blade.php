@extends('layouts.app', [
    'title' => $product->name,
    'pageHeading' => 'Product Details',
    'pageSubheading' => 'Price reference, stock status, and product specifications.'
])

@section('content')
<div class="space-y-6">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex items-center justify-between">
        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Back to All Products</span>
        </a>

        @if($isAdmin)
            <div class="flex items-center gap-2">
                <a href="{{ route('products.edit', $product) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-xs sm:text-sm font-medium transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Product</span>
                </a>
                <form action="{{ route('products.destroy', $product) }}" method="POST"
                    onsubmit="return confirm('Are you sure you want to delete this product?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-xs sm:text-sm font-medium transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Delete</span>
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- Main Product Showcase Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Image Gallery (4 columns on lg) -->
        <div class="lg:col-span-5 space-y-4">
            <!-- Main Preview Box -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                <div class="aspect-square rounded-xl bg-slate-50 border border-slate-100 overflow-hidden flex items-center justify-center">
                    @if($product->primary_image_url)
                        <img id="main-preview-image" src="{{ $product->primary_image_url }}" alt="{{ $product->name }}"
                            class="w-full h-full object-contain p-2">
                    @else
                        <div class="text-center p-8 text-slate-400">
                            <svg class="w-16 h-16 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="text-xs">No image available</span>
                        </div>
                    @endif
                </div>

                <!-- Thumbnails -->
                @if($product->images->count() > 1)
                    <div class="flex items-center gap-3 mt-4 overflow-x-auto pb-1">
                        @foreach($product->images as $img)
                            <button type="button" onclick="document.getElementById('main-preview-image').src = '{{ $img->url }}'"
                                class="w-16 h-16 rounded-lg bg-slate-50 border border-slate-200 hover:border-blue-500 overflow-hidden shrink-0 transition focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <img src="{{ $img->url }}" alt="Thumbnail" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Quick Identification Card -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
                <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Product Identifiers</h3>
                <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
                    <div class="py-2 flex justify-between">
                        <dt class="text-slate-500">SKU / Code:</dt>
                        <dd class="font-mono font-bold text-slate-900 bg-slate-100 px-1.5 py-0.5 rounded">{{ $product->sku }}</dd>
                    </div>
                    <div class="py-2 flex justify-between">
                        <dt class="text-slate-500">Category:</dt>
                        <dd class="font-semibold text-slate-800">{{ $product->category->name ?? 'None' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between">
                        <dt class="text-slate-500">Brand:</dt>
                        <dd class="font-semibold text-slate-800">{{ $product->brand ?? 'Unbranded / Generic' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between">
                        <dt class="text-slate-500">Model Number:</dt>
                        <dd class="font-mono text-slate-800">{{ $product->model_number ?? 'N/A' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between">
                        <dt class="text-slate-500">Status:</dt>
                        <dd>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $product->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                                {{ ucfirst($product->status) }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Right: Core Price, Stock, Admin Profit & Adjustments (7 columns on lg) -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Product Header -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                <div>
                    <span class="text-xs font-bold text-blue-600 uppercase tracking-wider">
                        {{ $product->category->name ?? 'Electrical Products' }}
                    </span>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1 leading-snug">
                        {{ $product->name }}
                    </h1>
                    @if($product->short_description)
                        <p class="text-sm text-slate-600 mt-2">{{ $product->short_description }}</p>
                    @endif
                </div>

                <!-- Price Reference Cards (High Priority for Staff Bargaining) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <!-- Normal Selling Price -->
                    <div class="bg-blue-50/60 rounded-xl p-5 border border-blue-200">
                        <div class="flex items-center justify-between text-blue-900 mb-1">
                            <span class="text-xs font-bold uppercase tracking-wider">Normal Selling Price</span>
                            <span class="text-xs font-medium text-blue-700">Retail</span>
                        </div>
                        <div class="text-3xl font-extrabold text-blue-950 font-mono">
                            {{ $currencySymbol }}{{ number_format($product->selling_price, 2) }}
                        </div>
                        <p class="text-[11px] text-blue-700 mt-1">Standard counter price quoted to customer</p>
                    </div>

                    <!-- Minimum Selling Price (Lowest Bargaining Floor) -->
                    <div class="bg-amber-50/60 rounded-xl p-5 border border-amber-200">
                        <div class="flex items-center justify-between text-amber-900 mb-1">
                            <span class="text-xs font-bold uppercase tracking-wider">Minimum Price</span>
                            <span class="px-2 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold">Bargain Floor</span>
                        </div>
                        <div class="text-3xl font-extrabold text-amber-950 font-mono">
                            {{ $currencySymbol }}{{ number_format($product->minimum_selling_price, 2) }}
                        </div>
                        <p class="text-[11px] text-amber-700 mt-1">Lowest acceptable price during customer negotiation</p>
                    </div>
                </div>

                <!-- Live Stock Status Row -->
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="text-left">
                            <span class="text-xs text-slate-500 font-medium block">Current Stock Available</span>
                            <span class="text-2xl font-bold text-slate-900 font-mono">{{ $product->current_stock }} <span class="text-sm font-normal text-slate-500">pcs</span></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $product->stock_badge_color }}">
                            {{ $product->stock_status_label }}
                        </span>
                        <span class="text-xs text-slate-400">Alert threshold: {{ $product->low_stock_threshold }} pcs</span>
                    </div>
                </div>

                @if($isAdmin)
                    <!-- ADMIN-ONLY SENSITIVE FINANCIAL METRICS (Strictly hidden from storekeepers) -->
                    <div class="bg-emerald-50/40 rounded-xl p-5 border border-emerald-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span class="text-xs font-bold text-emerald-900 uppercase tracking-wider">Owner Only Financials</span>
                            </div>
                            <span class="text-[10px] font-semibold uppercase bg-emerald-200 text-emerald-900 px-2 py-0.5 rounded">Confidential</span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div class="bg-white p-3 rounded-lg border border-emerald-100">
                                <span class="text-slate-500 block text-[11px]">Purchase Price</span>
                                <span class="text-base font-bold text-slate-900 font-mono">{{ $currencySymbol }}{{ number_format($product->purchase_price, 2) }}</span>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-emerald-100">
                                <span class="text-slate-500 block text-[11px]">Unit Margin</span>
                                <span class="text-base font-bold text-emerald-700 font-mono">{{ $currencySymbol }}{{ number_format($product->margin, 2) }}</span>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-emerald-100">
                                <span class="text-slate-500 block text-[11px]">Inventory Value</span>
                                <span class="text-base font-bold text-slate-900 font-mono">{{ $currencySymbol }}{{ number_format($product->purchase_price * $product->current_stock, 2) }}</span>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-emerald-100">
                                <span class="text-slate-500 block text-[11px]">Potential Profit</span>
                                <span class="text-base font-bold text-emerald-700 font-mono">{{ $currencySymbol }}{{ number_format($product->potential_profit, 2) }}</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Quick Stock Adjustment Form -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                        <h3 class="text-sm font-bold text-slate-900">Quick Stock Adjustment</h3>
                    </div>
                    <span class="text-xs text-slate-500">Logged with user stamp</span>
                </div>

                <form action="{{ route('inventory.stock.adjust') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Action Type</label>
                            <select name="type" required
                                class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-3 text-slate-800 focus:ring-1 focus:ring-blue-600">
                                <option value="Stock Added">Add Stock (+)</option>
                                <option value="Stock Removed">Remove Stock (-)</option>
                                <option value="Manual Adjustment">Set New Exact Total (=)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Quantity</label>
                            <input type="number" name="quantity" min="1" required
                                placeholder="e.g. 5"
                                class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-3 text-slate-800 focus:ring-1 focus:ring-blue-600">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Reason / Note</label>
                            <input type="text" name="reason" required
                                placeholder="e.g. New delivery, Damaged, Retail sale"
                                class="w-full text-xs sm:text-sm bg-white border border-slate-300 rounded-lg py-2 px-3 text-slate-800 focus:ring-1 focus:ring-blue-600">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-xs sm:text-sm transition shadow-sm">
                            Update Product Stock
                        </button>
                    </div>
                </form>
            </div>

            <!-- Full Description & Notes -->
            @if($product->description || $product->notes)
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs space-y-4">
                    @if($product->description)
                        <div>
                            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Technical Description & Specifications</h3>
                            <div class="text-xs sm:text-sm text-slate-700 whitespace-pre-line leading-relaxed">
                                {{ $product->description }}
                            </div>
                        </div>
                    @endif

                    @if($product->notes)
                        <div class="pt-3 border-t border-slate-100">
                            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Internal Notes</h3>
                            <p class="text-xs text-slate-600 italic">{{ $product->notes }}</p>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Stock History Audit Trail for this product -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Stock Movement History</h3>
                    <span class="text-xs text-slate-500">{{ $product->stockHistories->count() }} log entries</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider font-semibold">
                                <th class="py-2.5 px-4">Date & Time</th>
                                <th class="py-2.5 px-4">Staff / User</th>
                                <th class="py-2.5 px-4">Action</th>
                                <th class="py-2.5 px-4 text-center">Previous</th>
                                <th class="py-2.5 px-4 text-center">Change</th>
                                <th class="py-2.5 px-4 text-center">New Total</th>
                                <th class="py-2.5 px-4">Reason / Note</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($product->stockHistories as $history)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-2.5 px-4 text-slate-600 whitespace-nowrap">
                                        {{ $history->created_at->format('d M Y, h:i A') }}
                                    </td>
                                    <td class="py-2.5 px-4 font-medium text-slate-800">
                                        {{ $history->user->name ?? 'System' }}
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold {{ $history->type === 'Stock Added' ? 'bg-emerald-50 text-emerald-700' : ($history->type === 'Stock Removed' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-700') }}">
                                            {{ $history->type }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 text-center font-mono">{{ $history->previous_quantity }}</td>
                                    <td class="py-2.5 px-4 text-center font-mono font-bold {{ $history->quantity_changed > 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ $history->quantity_changed > 0 ? '+' : '' }}{{ $history->quantity_changed }}
                                    </td>
                                    <td class="py-2.5 px-4 text-center font-mono font-bold text-slate-900">{{ $history->new_quantity }}</td>
                                    <td class="py-2.5 px-4 text-slate-600 max-w-xs truncate">{{ $history->reason ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-slate-400">
                                        No stock modification history recorded yet for this product.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

