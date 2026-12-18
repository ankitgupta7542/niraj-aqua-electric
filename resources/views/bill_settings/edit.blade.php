@extends('layouts.app', [
    'title' => 'Bill Settings',
    'pageHeading' => 'Bill Settings',
])

@php
    $inputClass = 'w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600';
    $ticked = old('default_options', old('_token') ? [] : $settings['default_options']);
@endphp

@section('content')
<div class="max-w-2xl mx-auto space-y-4">
    <div class="rounded-xl bg-blue-50 border border-blue-200 p-4 text-sm text-blue-900 flex flex-col sm:flex-row sm:items-center gap-3">
        <p class="flex-1">Change anything below and press <span class="font-semibold">Save</span>. Then open the sample bill to see how it looks.</p>
        <a href="{{ route('bill-settings.preview') }}" target="_blank" rel="noopener"
            class="inline-flex justify-center px-4 py-2 bg-white border border-blue-300 text-blue-700 rounded-lg font-semibold hover:bg-blue-100 shrink-0">
            See sample bill
        </a>
    </div>

    <form action="{{ route('bill-settings.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <!-- Shop details -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Shop details on the bill</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Shop name, address and phone come from
                    <a href="{{ route('settings.index') }}" class="text-blue-600 font-semibold hover:underline">Store Settings</a>:
                    <span class="text-slate-700">{{ $seller['name'] }}</span>
                </p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Shop GSTIN number</label>
                <input type="text" name="shop_gstin" value="{{ old('shop_gstin', $settings['shop_gstin']) }}" maxlength="15"
                    placeholder="09ABCDE1234F1Z5" class="{{ $inputClass }} uppercase font-mono">
                <p class="text-[11px] text-slate-400 mt-1">15 characters. Leave empty if the shop is not registered for GST.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">State</label>
                    <input type="text" name="shop_state" value="{{ old('shop_state', $settings['shop_state']) }}" maxlength="100"
                        placeholder="e.g. Uttar Pradesh" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shop email <span class="font-normal text-slate-400">(optional)</span></label>
                    <input type="email" name="shop_email" value="{{ old('shop_email', $settings['shop_email']) }}" maxlength="255" class="{{ $inputClass }}">
                </div>
            </div>
        </section>

        <!-- Numbering and titles -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Bill number and heading</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bill number starts with</label>
                <input type="text" name="number_prefix" required value="{{ old('number_prefix', $settings['number_prefix']) }}" maxlength="20"
                    class="{{ $inputClass }} font-mono">
                <p class="text-[11px] text-slate-400 mt-1">Next bill will be <span class="font-mono font-semibold text-slate-600">{{ $nextNumber }}</span>. Letters, numbers, "-" and "/" only, e.g. NAE/26-27/</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Heading on GST bills</label>
                    <input type="text" name="gst_bill_title" required value="{{ old('gst_bill_title', $settings['gst_bill_title']) }}" maxlength="60" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Heading on bills without GST</label>
                    <input type="text" name="plain_bill_title" required value="{{ old('plain_bill_title', $settings['plain_bill_title']) }}" maxlength="60" class="{{ $inputClass }}">
                </div>
            </div>
        </section>

        <!-- GST -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">GST</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Usual GST rate</label>
                <select name="default_gst_rate" class="{{ $inputClass }}">
                    @foreach(\App\Models\Bill::GST_RATES as $rate)
                        <option value="{{ $rate }}" @selected((float) old('default_gst_rate', $settings['default_gst_rate']) === (float) $rate)>{{ $rate }}%</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Used for products that have no GST rate of their own (set it on the product's edit page).</p>
            </div>

            <fieldset>
                <legend class="block text-xs font-semibold text-slate-700 mb-1">Are your selling prices including GST?</legend>
                @php($include = old('prices_include_gst', $settings['prices_include_gst'] ? '1' : '0'))
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <label class="flex items-start gap-2 p-3 border border-slate-200 rounded-lg cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="prices_include_gst" value="1" @checked($include === '1') class="mt-0.5 text-blue-600">
                        <span class="text-sm"><span class="font-semibold">Yes, GST included</span><span class="block text-xs text-slate-500">₹118 price = ₹100 + ₹18 GST</span></span>
                    </label>
                    <label class="flex items-start gap-2 p-3 border border-slate-200 rounded-lg cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                        <input type="radio" name="prices_include_gst" value="0" @checked($include === '0') class="mt-0.5 text-blue-600">
                        <span class="text-sm"><span class="font-semibold">No, add GST on top</span><span class="block text-xs text-slate-500">₹100 price + ₹18 GST = ₹118</span></span>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend class="block text-xs font-semibold text-slate-700 mb-1">New bills are GST bills?</legend>
                @php($gstDefault = old('gst_bill_by_default', $settings['gst_bill_by_default'] ? '1' : '0'))
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-lg cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 text-sm">
                        <input type="radio" name="gst_bill_by_default" value="1" @checked($gstDefault === '1') class="text-blue-600"> Yes
                    </label>
                    <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-lg cursor-pointer has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 text-sm">
                        <input type="radio" name="gst_bill_by_default" value="0" @checked($gstDefault === '0') class="text-blue-600"> No
                    </label>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Staff can still change it on each bill.</p>
            </fieldset>
        </section>

        <!-- Default checkboxes -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">What to show on bills (ticked by default)</h2>
                <p class="text-xs text-slate-500 mt-0.5">These boxes come ticked on every new bill. Staff can untick them for a single bill.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
                @foreach(\App\Models\Bill::DISPLAY_OPTIONS as $key => $label)
                    <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-slate-50 cursor-pointer text-sm text-slate-700">
                        <input type="checkbox" name="default_options[]" value="{{ $key }}" @checked(in_array($key, $ticked, true))
                            class="h-4 w-4 rounded border-slate-300 text-blue-600">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </section>

        <!-- Extra fields -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Extra fields on the bill</h2>
                <p class="text-xs text-slate-500 mt-0.5">Write a name to add a box to the bill form, e.g. "Vehicle No", "Warranty", "Payment mode". Leave empty to remove it.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @for($slot = 0; $slot < \App\Models\Bill::CUSTOM_FIELD_SLOTS; $slot++)
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Extra field {{ $slot + 1 }}</label>
                        <input type="text" name="custom_fields[{{ $slot }}]" maxlength="40"
                            value="{{ old("custom_fields.$slot", $settings['custom_fields'][$slot] ?? '') }}"
                            placeholder="{{ ['e.g. Payment mode', 'e.g. Warranty', 'e.g. Vehicle No', 'e.g. Delivery date', 'e.g. Site / Project'][$slot] ?? '' }}"
                            class="{{ $inputClass }}">
                    </div>
                @endfor
            </div>
        </section>

        <!-- Terms and footer -->
        <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Bottom of the bill</h2>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Terms & conditions</label>
                <textarea name="terms" rows="4" maxlength="2000" class="{{ $inputClass }}">{{ old('terms', $settings['terms']) }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">One point per line.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Thank-you line</label>
                <input type="text" name="footer_note" value="{{ old('footer_note', $settings['footer_note']) }}" maxlength="255" class="{{ $inputClass }}">
            </div>
        </section>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pb-6">
            <a href="{{ route('bill-settings.preview') }}" target="_blank" rel="noopener"
                class="text-center px-5 py-2.5 border border-slate-300 text-slate-700 rounded-lg text-sm font-semibold hover:bg-slate-50">
                See sample bill
            </a>
            <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold shadow-sm">
                Save Bill Settings
            </button>
        </div>
    </form>
</div>
@endsection
