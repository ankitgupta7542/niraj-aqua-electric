@extends('layouts.app', [
    'title' => 'Store Settings',
    'pageHeading' => 'Store Configuration & Preferences',
])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <form action="{{ route('settings.update') }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-4 sm:p-8 space-y-6">
        @csrf
        @method('PUT')

        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                Shop Information
            </h3>
            <p class="text-xs text-slate-500 mt-1">Branding displayed on top headers and printed price summaries.</p>
        </div>

        <div class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Store Name <span class="text-red-500">*</span></label>
                <input type="text" name="store_name" required value="{{ old('store_name', $settings['store_name']) }}"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Store Tagline / Subtitle</label>
                <input type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline']) }}"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Contact Phone</label>
                    <input type="text" name="store_phone" value="{{ old('store_phone', $settings['store_phone']) }}"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Currency Symbol <span class="text-red-500">*</span></label>
                    <input type="text" name="currency_symbol" required value="{{ old('currency_symbol', $settings['currency_symbol']) }}"
                        placeholder="e.g. ₹"
                        class="w-full text-sm font-bold rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Store Address</label>
                <textarea name="store_address" rows="2"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">{{ old('store_address', $settings['store_address']) }}</textarea>
            </div>
        </div>

        <div class="border-b border-slate-100 pb-4 pt-4 border-t">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                Inventory & Permissions
            </h3>
            <p class="text-xs text-slate-500 mt-1">Rules governing threshold warnings and storekeeper access.</p>
        </div>

        <div class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Default Low Stock Threshold (Units) <span class="text-red-500">*</span></label>
                <input type="number" min="0" name="default_low_stock_threshold" required
                    value="{{ old('default_low_stock_threshold', $settings['default_low_stock_threshold']) }}"
                    class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                <p class="text-[11px] text-slate-500 mt-1">Pre-filled default when adding new products.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Storekeeper Stock Adjustment Access</label>
                <select name="allow_storekeeper_adjust_stock" required
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                    <option value="1" {{ old('allow_storekeeper_adjust_stock', $settings['allow_storekeeper_adjust_stock']) == '1' ? 'selected' : '' }}>
                        Enabled — Storekeepers may record stock addition / removal with reason
                    </option>
                    <option value="0" {{ old('allow_storekeeper_adjust_stock', $settings['allow_storekeeper_adjust_stock']) == '0' ? 'selected' : '' }}>
                        Disabled — Only Admin / Owner can adjust stock levels
                    </option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <button type="submit"
                class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition shadow-sm">
                Save Settings
            </button>
        </div>
    </form>

    <form action="{{ route('settings.inventory.clear') }}" method="POST"
        class="bg-white rounded-xl border border-red-200 p-4 sm:p-8 space-y-4"
        onsubmit="return confirm('This permanently removes ALL products, categories, bills and stock history. Continue?');">
        @csrf

        <div class="border-b border-red-100 pb-4">
            <h3 class="text-sm font-bold text-red-700 uppercase tracking-wider flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                Remove Demo Data
            </h3>
            <p class="text-xs text-slate-500 mt-1">
                Use this once before you start entering your real products. It permanently removes every product,
                category, bill and stock history entry. Users, store settings, bill settings and the activity log are kept,
                and bill numbers start again from 1. This cannot be undone.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="clear_current_password" class="block text-xs font-semibold text-slate-700 mb-1">Your Password <span class="text-red-500">*</span></label>
                <x-password-input id="clear_current_password" name="current_password" required autocomplete="current-password"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-red-600 focus:border-red-600" />
                @error('current_password')
                    <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="clear_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Type DELETE to confirm <span class="text-red-500">*</span></label>
                <input id="clear_confirmation" type="text" name="confirmation" required autocomplete="off" placeholder="DELETE"
                    class="w-full text-sm font-mono rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-red-600 focus:border-red-600">
                @error('confirmation')
                    <p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit"
                class="px-6 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold transition shadow-sm">
                Remove All Demo Data
            </button>
        </div>
    </form>
</div>
@endsection

