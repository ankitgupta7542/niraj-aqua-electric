@extends('layouts.app', [
    'title' => 'Bill '.$bill->bill_number,
    'pageHeading' => 'Bill '.$bill->bill_number,
])

@php
    $money = fn ($value) => $currencySymbol.number_format((float) $value, 2);
@endphp

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('bills.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-900">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            All bills
        </a>
        <a href="{{ route('bills.create') }}" class="text-sm font-semibold text-blue-600 hover:underline">+ New bill</a>
    </div>

    @if($bill->isCancelled())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <p class="font-bold">This bill was cancelled</p>
            <p class="text-xs mt-0.5">
                {{ $bill->cancelled_at?->format('d M Y, h:i A') }} by {{ $bill->canceller->name ?? 'admin' }}.
                Reason: {{ $bill->cancel_reason }}. Its items were added back to stock.
            </p>
        </div>
    @endif

    <!-- Print / PDF -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="flex-1">
                <p class="text-xs text-slate-500">{{ $bill->title() }} · {{ $bill->bill_date->format('d M Y') }}</p>
                <p class="text-2xl font-bold font-mono text-slate-900">{{ $money($bill->grand_total) }}</p>
                <p class="text-xs text-slate-500">{{ $bill->customer_name ?: 'Cash customer' }} @if($bill->customer_phone) · {{ $bill->customer_phone }} @endif</p>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex">
                <a href="{{ route('bills.print', ['bill' => $bill, 'autoprint' => 1]) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center justify-center gap-2 px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print
                </a>
                <a href="{{ route('bills.pdf', $bill) }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-sm font-bold">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Download PDF
                </a>
            </div>
        </div>
        <a href="{{ route('bills.print', $bill) }}" target="_blank" rel="noopener" class="inline-block mt-3 text-xs font-semibold text-blue-600 hover:underline">See how the bill looks &rarr;</a>
    </section>

    <!-- Items -->
    <section class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Items</h3>
            <span class="text-xs text-slate-500">{{ $bill->items->count() }} {{ Str::plural('item', $bill->items->count()) }}</span>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($bill->items as $item)
                <div class="px-4 py-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 break-words">{{ $item->product_name }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $item->quantity }} × {{ $money($item->unit_price) }}
                            @if($bill->is_gst_bill) · GST {{ (float) $item->gst_rate }}% @endif
                            @if(! $item->product_id) · extra item @endif
                        </p>
                    </div>
                    <span class="font-mono font-bold text-sm text-slate-900 shrink-0">{{ $money($item->line_total) }}</span>
                </div>
            @endforeach
        </div>
        <dl class="px-4 py-3 bg-slate-50 border-t border-slate-200 text-sm space-y-1">
            @if($bill->is_gst_bill)
                <div class="flex justify-between"><dt class="text-slate-500">Taxable amount</dt><dd class="font-mono">{{ $money($bill->taxable_amount) }}</dd></div>
                @if($bill->is_inter_state)
                    <div class="flex justify-between"><dt class="text-slate-500">IGST</dt><dd class="font-mono">{{ $money($bill->igst_amount) }}</dd></div>
                @else
                    <div class="flex justify-between"><dt class="text-slate-500">CGST</dt><dd class="font-mono">{{ $money($bill->cgst_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">SGST</dt><dd class="font-mono">{{ $money($bill->sgst_amount) }}</dd></div>
                @endif
            @endif
            @if((float) $bill->round_off !== 0.0)
                <div class="flex justify-between"><dt class="text-slate-500">Round off</dt><dd class="font-mono">{{ number_format((float) $bill->round_off, 2) }}</dd></div>
            @endif
            <div class="flex justify-between text-base font-bold pt-1 border-t border-slate-200"><dt>Total</dt><dd class="font-mono">{{ $money($bill->grand_total) }}</dd></div>
        </dl>
    </section>

    <!-- Change what's printed -->
    <details class="bg-white rounded-xl border border-slate-200 group">
        <summary class="px-4 py-3 cursor-pointer text-sm font-bold text-slate-900 flex items-center justify-between">
            Change what is shown on this bill
            <svg class="w-4 h-4 text-slate-400 group-open:rotate-180 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <form action="{{ route('bills.options.update', $bill) }}" method="POST" class="px-4 pb-4 space-y-3">
            @csrf
            @method('PUT')
            <p class="text-xs text-slate-500">Amounts never change here. Only the details printed on the bill.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
                @foreach(\App\Models\Bill::DISPLAY_OPTIONS as $key => $label)
                    <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-slate-50 cursor-pointer text-sm text-slate-700">
                        <input type="checkbox" name="options[]" value="{{ $key }}" @checked($bill->shows($key))
                            class="h-4 w-4 rounded border-slate-300 text-blue-600">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-lg text-sm font-semibold">Save layout</button>
        </form>
    </details>

    <!-- Details -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 text-sm">
        <dl class="divide-y divide-slate-100">
            <div class="py-2 flex justify-between gap-3"><dt class="text-slate-500">Made by</dt><dd class="text-right">{{ $bill->user->name ?? '—' }} · {{ $bill->created_at->format('d M Y, h:i A') }}</dd></div>
            @if($bill->customer_address)
                <div class="py-2 flex justify-between gap-3"><dt class="text-slate-500">Address</dt><dd class="text-right break-words">{{ $bill->customer_address }}</dd></div>
            @endif
            @if($bill->customer_gstin)
                <div class="py-2 flex justify-between gap-3"><dt class="text-slate-500">Customer GSTIN</dt><dd class="font-mono text-right">{{ $bill->customer_gstin }}</dd></div>
            @endif
            @foreach($bill->custom_fields ?? [] as $field)
                <div class="py-2 flex justify-between gap-3"><dt class="text-slate-500">{{ $field['label'] }}</dt><dd class="text-right break-words">{{ $field['value'] }}</dd></div>
            @endforeach
            @if($bill->notes)
                <div class="py-2 flex justify-between gap-3"><dt class="text-slate-500">Note</dt><dd class="text-right break-words">{{ $bill->notes }}</dd></div>
            @endif
        </dl>
    </section>

    @if($isAdmin && ! $bill->isCancelled())
        <!-- Cancel (admin only) -->
        <details class="bg-white rounded-xl border border-red-200">
            <summary class="px-4 py-3 cursor-pointer text-sm font-bold text-red-700">Cancel this bill</summary>
            <form action="{{ route('bills.cancel', $bill) }}" method="POST" class="px-4 pb-4 space-y-3"
                onsubmit="return confirm(@js("Cancel bill {$bill->bill_number}? Its items will be added back to stock."));">
                @csrf
                <p class="text-xs text-slate-500">The bill stays in the list marked as cancelled, and its products are added back to stock.</p>
                <input type="text" name="cancel_reason" required maxlength="255" placeholder="Reason, e.g. Customer returned the items"
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-red-600">
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold">Cancel bill</button>
            </form>
        </details>
    @endif
</div>
@endsection
