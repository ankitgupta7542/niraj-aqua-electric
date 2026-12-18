@extends('layouts.app', [
    'title' => $product->name,
    'pageHeading' => 'Product Details',
])

@section('content')
<div class="space-y-4">
    <!-- Top bar -->
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-slate-900">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            All products
        </a>

        @if($isAdmin)
            <div class="flex items-center gap-2">
                <a href="{{ route('products.edit', $product) }}"
                    class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-sm font-medium">
                    Edit
                </a>
                <form action="{{ route('products.destroy', $product) }}" method="POST"
                    onsubmit="return confirm(@js("Delete product '{$product->name}'?"));">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-sm font-medium">
                        Delete
                    </button>
                </form>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Main column -->
        <div class="lg:col-span-2 space-y-4">
            <!-- Name, prices, stock -->
            <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
                <div>
                    <p class="text-xs font-bold text-blue-600 uppercase tracking-wider">{{ $product->category->name ?? 'General' }}</p>
                    <h1 class="text-lg sm:text-2xl font-extrabold text-slate-900 mt-1 leading-snug">{{ $product->name }}</h1>
                    @if($product->short_description)
                        <p class="text-sm text-slate-600 mt-1">{{ $product->short_description }}</p>
                    @endif
                    @if($product->status !== 'active')
                        <span class="inline-block mt-2 px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-xs font-semibold">Inactive · hidden from staff</span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-blue-50 rounded-xl p-3 sm:p-4 border border-blue-200">
                        <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-blue-800">Selling Price</span>
                        <div class="text-xl sm:text-3xl font-extrabold text-blue-950 font-mono mt-1 break-all">
                            {{ $currencySymbol }}{{ number_format($product->selling_price, 2) }}
                        </div>
                        <p class="text-[11px] text-blue-700 mt-1 hidden sm:block">Normal counter price</p>
                    </div>
                    <div class="bg-amber-50 rounded-xl p-3 sm:p-4 border border-amber-200">
                        <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-amber-800">Minimum Price</span>
                        <div class="text-xl sm:text-3xl font-extrabold text-amber-950 font-mono mt-1 break-all">
                            {{ $currencySymbol }}{{ number_format($product->minimum_selling_price, 2) }}
                        </div>
                        <p class="text-[11px] text-amber-700 mt-1 hidden sm:block">Lowest price after bargaining</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 rounded-xl p-3 border border-slate-200">
                    <div>
                        <span class="text-xs text-slate-500 block">In stock</span>
                        <span class="text-2xl font-bold text-slate-900 font-mono">{{ $product->current_stock }}</span>
                        <span class="text-sm text-slate-500">pcs</span>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $product->stock_badge_color }}">
                            {{ $product->stock_status_label }}
                        </span>
                        <span class="block text-[11px] text-slate-400 mt-1">Alert at {{ $product->low_stock_threshold }} pcs</span>
                    </div>
                </div>
            </section>

            <!-- Stock update -->
            @if($canAdjustStock)
                <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6">
                    <h3 class="text-sm font-bold text-slate-900 mb-3">Update Stock</h3>
                    <form action="{{ route('inventory.stock.adjust') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div class="col-span-2 sm:col-span-1">
                                <label for="adjust-type" class="block text-xs font-semibold text-slate-600 mb-1">Action</label>
                                <select id="adjust-type" name="type" required
                                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2.5 px-3 text-slate-800 focus:ring-1 focus:ring-blue-600">
                                    <option value="Stock Added">Add stock (+)</option>
                                    <option value="Stock Removed">Remove stock (−)</option>
                                    <option value="Manual Adjustment">Set exact count (=)</option>
                                </select>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="adjust-quantity" class="block text-xs font-semibold text-slate-600 mb-1">Quantity</label>
                                <input id="adjust-quantity" type="number" inputmode="numeric" name="quantity" min="0" required placeholder="e.g. 5"
                                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2.5 px-3 text-slate-800 focus:ring-1 focus:ring-blue-600">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="adjust-reason" class="block text-xs font-semibold text-slate-600 mb-1">Reason</label>
                                <input id="adjust-reason" type="text" name="reason" required maxlength="255" placeholder="e.g. New delivery, Sold"
                                    class="w-full text-sm bg-white border border-slate-300 rounded-lg py-2.5 px-3 text-slate-800 focus:ring-1 focus:ring-blue-600">
                            </div>
                        </div>

                        <button type="submit"
                            class="w-full sm:w-auto px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
                            Save Stock Change
                        </button>
                    </form>
                </section>
            @endif

            <!-- Stock history -->
            <section class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Stock History</h3>
                    <span class="text-xs text-slate-500">{{ $product->stock_histories_count }} {{ Str::plural('entry', $product->stock_histories_count) }}</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($product->stockHistories as $history)
                        <div class="px-4 py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm text-slate-800">
                                    <span class="font-semibold">{{ $history->type }}</span>
                                    <span class="text-slate-400">·</span>
                                    {{ $history->user->name ?? 'System' }}
                                </p>
                                <p class="text-xs text-slate-500">{{ $history->created_at->format('d M Y, h:i A') }}</p>
                                @if($history->reason)
                                    <p class="text-xs text-slate-600 italic mt-0.5 break-words">{{ $history->reason }}</p>
                                @endif
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-mono font-bold text-sm {{ $history->quantity_changed > 0 ? 'text-emerald-600' : ($history->quantity_changed < 0 ? 'text-red-600' : 'text-slate-600') }}">
                                    {{ $history->quantity_changed > 0 ? '+' : '' }}{{ $history->quantity_changed }}
                                </span>
                                <p class="text-[11px] text-slate-400 font-mono">{{ $history->previous_quantity }} → {{ $history->new_quantity }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-center text-slate-400 text-sm">No stock changes recorded yet.</p>
                    @endforelse
                </div>
                @if($product->stock_histories_count > $product->stockHistories->count())
                    <a href="{{ route('inventory.history', ['product_id' => $product->id]) }}"
                        class="block px-4 py-3 border-t border-slate-100 text-center text-sm font-semibold text-blue-600 hover:bg-slate-50">
                        View all {{ $product->stock_histories_count }} entries
                    </a>
                @endif
            </section>
        </div>

        <!-- Side column -->
        <div class="space-y-4">
            @if($isAdmin)
                <!-- Owner-only financials -->
                <section class="bg-emerald-50 rounded-xl p-4 border border-emerald-200">
                    <h3 class="text-xs font-bold text-emerald-900 uppercase tracking-wider mb-3">Owner Only Financials</h3>
                    <dl class="grid grid-cols-2 gap-2 text-xs">
                        <div class="bg-white p-2.5 rounded-lg border border-emerald-100">
                            <dt class="text-slate-500">Purchase Price</dt>
                            <dd class="text-sm font-bold text-slate-900 font-mono">{{ $currencySymbol }}{{ number_format($product->purchase_price, 2) }}</dd>
                        </div>
                        <div class="bg-white p-2.5 rounded-lg border border-emerald-100">
                            <dt class="text-slate-500">Unit Margin</dt>
                            <dd class="text-sm font-bold text-emerald-700 font-mono">{{ $currencySymbol }}{{ number_format($product->margin, 2) }}</dd>
                        </div>
                        <div class="bg-white p-2.5 rounded-lg border border-emerald-100">
                            <dt class="text-slate-500">Inventory Value</dt>
                            <dd class="text-sm font-bold text-slate-900 font-mono">{{ $currencySymbol }}{{ number_format($product->purchase_price * $product->current_stock, 2) }}</dd>
                        </div>
                        <div class="bg-white p-2.5 rounded-lg border border-emerald-100">
                            <dt class="text-slate-500">Potential Profit</dt>
                            <dd class="text-sm font-bold text-emerald-700 font-mono">{{ $currencySymbol }}{{ number_format($product->potential_profit, 2) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif

            <!-- Identifiers -->
            <section class="bg-white rounded-xl border border-slate-200 p-4">
                <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Details</h3>
                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-slate-500 shrink-0">SKU</dt>
                        <dd class="font-mono font-semibold text-slate-900 text-right break-all">{{ $product->sku }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-slate-500 shrink-0">Brand</dt>
                        <dd class="font-medium text-slate-800 text-right">{{ $product->brand ?? '—' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-slate-500 shrink-0">Model</dt>
                        <dd class="font-mono text-slate-800 text-right break-all">{{ $product->model_number ?? '—' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-slate-500 shrink-0">HSN / GST</dt>
                        <dd class="font-mono text-slate-800 text-right">{{ $product->hsn_code ?? '—' }} · {{ $product->gst_rate !== null ? (float) $product->gst_rate.'%' : 'Default' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-3">
                        <dt class="text-slate-500 shrink-0">Category</dt>
                        <dd class="font-medium text-slate-800 text-right">{{ $product->category->name ?? 'General' }}</dd>
                    </div>
                </dl>
            </section>

            @if($product->description || $product->notes)
                <section class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
                    @if($product->description)
                        <div>
                            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Description</h3>
                            <p class="text-sm text-slate-700 whitespace-pre-line break-words">{{ $product->description }}</p>
                        </div>
                    @endif
                    @if($product->notes)
                        <div class="{{ $product->description ? 'pt-3 border-t border-slate-100' : '' }}">
                            <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Internal Notes</h3>
                            <p class="text-sm text-slate-600 whitespace-pre-line break-words">{{ $product->notes }}</p>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</div>
@endsection
