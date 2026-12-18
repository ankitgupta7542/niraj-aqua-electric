@extends('layouts.app', [
    'title' => 'New Bill',
    'pageHeading' => 'New Bill',
])

@php
    $inputClass = 'w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600';
    $oldOptions = old('options', old('_token') ? [] : $settings['default_options']);
    $definedCustomFields = collect($settings['custom_fields'])->filter(fn ($label) => $label !== '');
@endphp

@section('content')
<form action="{{ route('bills.store') }}" method="POST" class="max-w-4xl mx-auto space-y-4 pb-28" data-bill-form>
    @csrf

    <script type="application/json" id="bill-form-config">@json($formConfig)</script>

    <!-- Items -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">1. Add items</h2>
            <span class="text-xs text-slate-500" data-item-count>0 items</span>
        </div>

        <div class="relative">
            <label for="bill-product-search" class="sr-only">Search product</label>
            <input id="bill-product-search" type="search" autocomplete="off" data-product-search
                placeholder="Type product name, brand or code to add..."
                class="{{ $inputClass }} pl-9">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <div data-search-results class="hidden absolute z-20 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-lg max-h-72 overflow-y-auto divide-y divide-slate-100"></div>
        </div>

        <div data-rows class="space-y-2"></div>

        <p data-empty class="text-center text-sm text-slate-400 py-6 border border-dashed border-slate-200 rounded-lg">
            Search a product above to add it to the bill.
        </p>

        <button type="button" data-add-custom
            class="w-full sm:w-auto px-4 py-2 border border-dashed border-slate-300 text-slate-600 hover:bg-slate-50 rounded-lg text-sm font-medium">
            + Add other item (fitting / labour charges etc.)
        </button>
    </section>

    <!-- Customer -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-3">
        <h2 class="text-sm font-bold text-slate-900">2. Customer details <span class="font-normal text-slate-400">(optional)</span></h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Customer name</label>
                <input type="text" name="customer_name" value="{{ old('customer_name') }}" maxlength="255" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Phone</label>
                <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" maxlength="30" class="{{ $inputClass }}">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                <input type="text" name="customer_address" value="{{ old('customer_address') }}" maxlength="500" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Customer GSTIN <span class="font-normal text-slate-400">(business customers)</span></label>
                <input type="text" name="customer_gstin" value="{{ old('customer_gstin') }}" maxlength="15" data-customer-gstin
                    placeholder="09ABCDE1234F1Z5" class="{{ $inputClass }} uppercase">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bill date</label>
                <input type="date" name="bill_date" required value="{{ old('bill_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" class="{{ $inputClass }}">
            </div>
        </div>
    </section>

    <!-- GST -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-2">
        <h2 class="text-sm font-bold text-slate-900">3. GST</h2>
        <label class="flex items-start gap-3 p-2 rounded-lg hover:bg-slate-50 cursor-pointer">
            <input type="checkbox" name="is_gst_bill" value="1" data-gst-toggle
                @checked(old('_token') ? old('is_gst_bill') : $settings['gst_bill_by_default'])
                class="mt-0.5 h-5 w-5 rounded border-slate-300 text-blue-600">
            <span class="text-sm text-slate-800">
                <span class="font-semibold">GST bill</span>
                <span class="block text-xs text-slate-500">
                    Prices {{ $settings['prices_include_gst'] ? 'already include' : 'do not include' }} GST (change in Bill Settings). Untick for a simple bill without GST.
                </span>
            </span>
        </label>
        <label class="flex items-start gap-3 p-2 rounded-lg hover:bg-slate-50 cursor-pointer" data-inter-state-row>
            <input type="checkbox" name="is_inter_state" value="1" data-inter-state
                @checked(old('is_inter_state'))
                class="mt-0.5 h-5 w-5 rounded border-slate-300 text-blue-600">
            <span class="text-sm text-slate-800">
                <span class="font-semibold">Customer is from another state</span>
                <span class="block text-xs text-slate-500">Charges IGST instead of CGST + SGST. Ticked automatically when the customer GSTIN is from another state.</span>
            </span>
        </label>
    </section>

    @if($definedCustomFields->isNotEmpty())
        <!-- Extra fields -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-900">4. Extra details</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($definedCustomFields as $slot => $label)
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}</label>
                        <input type="text" name="custom_fields[{{ $slot }}]" value="{{ old("custom_fields.$slot") }}" maxlength="255" class="{{ $inputClass }}">
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Note and what to print -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 space-y-3">
        <h2 class="text-sm font-bold text-slate-900">{{ $definedCustomFields->isNotEmpty() ? '5' : '4' }}. What to show on the bill</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
            @foreach(\App\Models\Bill::DISPLAY_OPTIONS as $key => $label)
                <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-slate-50 cursor-pointer text-sm text-slate-700">
                    <input type="checkbox" name="options[]" value="{{ $key }}" @checked(in_array($key, $oldOptions, true))
                        class="h-4 w-4 rounded border-slate-300 text-blue-600">
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Note on the bill <span class="font-normal text-slate-400">(optional)</span></label>
            <textarea name="notes" rows="2" maxlength="1000" class="{{ $inputClass }}">{{ old('notes') }}</textarea>
        </div>
    </section>

    <!-- Sticky total bar -->
    <div class="fixed bottom-0 left-0 right-0 lg:left-64 z-20 bg-white border-t border-slate-200 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
        <div class="max-w-4xl mx-auto px-3 sm:px-6 py-3 flex items-center gap-3">
            <div class="flex-1 min-w-0">
                <p class="text-xs text-slate-500 truncate" data-tax-line>&nbsp;</p>
                <p class="text-xl font-bold text-slate-900 font-mono" data-grand-total>{{ $seller['currency'] }}0.00</p>
            </div>
            <button type="submit" data-submit
                class="px-6 py-3 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 text-white rounded-lg text-sm font-bold shadow-sm shrink-0">
                Save Bill
            </button>
        </div>
    </div>
</form>

<template id="bill-row-template">
    <div class="border border-slate-200 rounded-lg p-3 space-y-2" data-row>
        <input type="hidden" data-field="product_id">
        <div class="flex items-start gap-2">
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm text-slate-900 break-words" data-name-label></p>
                <input type="text" data-field="name" maxlength="255" placeholder="Item name, e.g. Fitting charges"
                    class="hidden w-full text-sm rounded-lg border border-slate-300 px-3 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600">
                <p class="text-[11px] text-slate-500" data-meta></p>
            </div>
            <button type="button" data-remove aria-label="Remove item" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 items-end">
            <label class="block">
                <span class="block text-[11px] font-semibold text-slate-500 mb-0.5">Qty</span>
                <input type="number" min="1" step="1" inputmode="numeric" data-field="quantity" required
                    class="w-full text-sm rounded-lg border border-slate-300 px-2.5 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600">
            </label>
            <label class="block">
                <span class="block text-[11px] font-semibold text-slate-500 mb-0.5">Price (each)</span>
                <input type="number" min="0" step="0.01" inputmode="decimal" data-field="unit_price" required
                    class="w-full text-sm rounded-lg border border-slate-300 px-2.5 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600">
            </label>
            <label class="block" data-gst-cell>
                <span class="block text-[11px] font-semibold text-slate-500 mb-0.5">GST</span>
                <select data-field="gst_rate" class="w-full text-sm rounded-lg border border-slate-300 px-2 py-2 text-slate-900 focus:ring-1 focus:ring-blue-600"></select>
            </label>
            <div class="col-span-3 sm:col-span-1 text-right">
                <span class="block text-[11px] font-semibold text-slate-500 mb-0.5">Amount</span>
                <span class="block text-base font-bold font-mono text-slate-900 py-1.5" data-line-total>0.00</span>
            </div>
        </div>
        <p class="hidden text-xs font-medium rounded-md px-2 py-1" data-warning></p>
    </div>
</template>
@endsection
