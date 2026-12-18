@extends('layouts.app', [
    'title' => 'Add New Product',
    'pageHeading' => 'Add New Product',
])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Back to All Products</span>
        </a>
    </div>

    <form action="{{ route('products.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Card 1: Basic Information -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                Basic Product Information
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Product Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required value="{{ old('name') }}"
                        placeholder="e.g. Polycab 1.5 Sqmm Copper Wire Red 90m"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SKU / Product Code <span class="text-red-500">*</span></label>
                    <input type="text" name="sku" required value="{{ old('sku') }}"
                        placeholder="e.g. WIR-PLY-15R"
                        class="w-full text-sm font-mono uppercase rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category <span class="text-red-500">*</span></label>
                    <select name="category_id" required
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="">Select Category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Brand</label>
                    <input type="text" name="brand" value="{{ old('brand') }}"
                        placeholder="e.g. Polycab, Philips, Taparia"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Model / Part Number</label>
                    <input type="text" name="model_number" value="{{ old('model_number') }}"
                        placeholder="e.g. Optima FR 1.5mm"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">HSN Code <span class="font-normal text-slate-400">(for GST bills)</span></label>
                    <input type="text" name="hsn_code" value="{{ old('hsn_code') }}" maxlength="20"
                        placeholder="e.g. 8544"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">GST Rate</label>
                    @php($selectedGstRate = old('gst_rate'))
                    <select name="gst_rate"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="">Use default from Bill Settings</option>
                        @foreach(\App\Models\Bill::GST_RATES as $rate)
                            <option value="{{ $rate }}" @selected($selectedGstRate !== '' && $selectedGstRate !== null && (float) $selectedGstRate === (float) $rate)>{{ $rate }}%</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" required
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                        <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active (Visible to Staff)</option>
                        <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive (Hidden from Staff)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Card 2: Pricing & Bargaining Thresholds -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                Pricing Structure
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Purchase Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                        <span class="text-[10px] text-amber-600 font-normal block">Admin only, hidden from staff</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="purchase_price" required value="{{ old('purchase_price') }}"
                        placeholder="0.00"
                        class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Selling Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                        <span class="text-[10px] text-slate-500 font-normal block">Standard retail price</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="selling_price" required value="{{ old('selling_price') }}"
                        placeholder="0.00"
                        class="w-full text-sm font-mono font-bold rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Minimum Price ({{ $currencySymbol }}) <span class="text-red-500">*</span>
                        <span class="text-[10px] text-amber-700 font-normal block">Lowest acceptable bargain floor</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="minimum_selling_price" required value="{{ old('minimum_selling_price') }}"
                        placeholder="0.00"
                        class="w-full text-sm font-mono font-bold rounded-lg border border-slate-300 px-3 py-2.5 text-amber-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>
            </div>
        </div>

        <!-- Card 3: Stock & Inventory Levels -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                Stock & Thresholds
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Opening Stock Quantity (pcs) <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="current_stock" required value="{{ old('current_stock', 0) }}"
                        class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Low Stock Warning Threshold <span class="text-red-500">*</span></label>
                    <input type="number" min="0" name="low_stock_threshold" required value="{{ old('low_stock_threshold', $defaultLowStock) }}"
                        class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                    <p class="text-[11px] text-slate-500 mt-1">Alert triggers when stock reaches or falls below this number.</p>
                </div>
            </div>
        </div>

        <!-- Card 4: Descriptions & Notes -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-slate-600"></span>
                Descriptions & Notes
            </h3>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Short Summary (Visible in quick previews)</label>
                    <input type="text" name="short_description" value="{{ old('short_description') }}"
                        placeholder="e.g. 90m roll, FR grade pure copper wire"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Technical Specifications / Description</label>
                    <textarea name="description" rows="3"
                        placeholder="Enter full technical details, compatibility, wire gauge, bulb socket type B22/E27, etc."
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Internal Notes (Supplier info, storage shelf location)</label>
                    <textarea name="notes" rows="2"
                        placeholder="e.g. Kept on Rack B-3, bought from Gupta Electrical Wholesale"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Submit & Cancel Buttons -->
        <div class="flex items-center justify-end gap-3 pt-4">
            <a href="{{ route('products.index') }}"
                class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit"
                class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                Save Product
            </button>
        </div>
    </form>
</div>
@endsection

