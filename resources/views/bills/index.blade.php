@extends('layouts.app', [
    'title' => 'Bills',
    'pageHeading' => 'Bills',
])

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <a href="{{ route('bills.create') }}"
            class="inline-flex items-center justify-center gap-1.5 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition sm:order-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Bill
        </a>
        @if($isAdmin && $salesTotal !== null)
            <p class="text-sm text-slate-600 sm:order-1">
                Sales in this list: <span class="font-bold text-slate-900 font-mono">{{ $currencySymbol }}{{ number_format((float) $salesTotal, 2) }}</span>
                <span class="text-xs text-slate-400">(cancelled bills not counted)</span>
            </p>
        @endif
    </div>

    <form action="{{ route('bills.index') }}" method="GET" class="bg-white rounded-xl p-3 sm:p-4 border border-slate-200 grid grid-cols-2 md:grid-cols-4 gap-2 sm:gap-3 text-sm">
        <div class="col-span-2 md:col-span-1">
            <label for="bill-search" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Search</label>
            <input id="bill-search" type="search" name="search" value="{{ $search }}" placeholder="Bill no, customer, phone..."
                class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
        </div>
        <div>
            <label for="bill-status" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Status</label>
            <select id="bill-status" name="status" onchange="this.form.submit()"
                class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                <option value="">All bills</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
        </div>
        <div>
            <label for="bill-from" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">From</label>
            <input id="bill-from" type="date" name="from_date" value="{{ $fromDate }}" onchange="this.form.submit()"
                class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
        </div>
        <div class="col-span-2 md:col-span-1">
            <label for="bill-to" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">To</label>
            <input id="bill-to" type="date" name="to_date" value="{{ $toDate }}" onchange="this.form.submit()"
                class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
        </div>
        @if($search || $status || $fromDate || $toDate)
            <div class="col-span-2 md:col-span-4 flex justify-end text-xs">
                <a href="{{ route('bills.index') }}" class="text-blue-600 hover:underline font-semibold">Clear all</a>
            </div>
        @endif
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="hidden md:grid grid-cols-12 gap-3 px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
            <div class="col-span-2">Bill No</div>
            <div class="col-span-2">Date</div>
            <div class="col-span-3">Customer</div>
            <div class="col-span-2">Made by</div>
            <div class="col-span-2 text-right">Total</div>
            <div class="col-span-1"></div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($bills as $bill)
                <a href="{{ route('bills.show', $bill) }}" class="block px-4 py-3 hover:bg-slate-50 md:grid md:grid-cols-12 md:gap-3 md:items-center">
                    <div class="flex items-center justify-between md:col-span-2">
                        <span class="font-mono font-semibold text-sm text-slate-900">{{ $bill->bill_number }}</span>
                        <span class="md:hidden font-mono font-bold text-slate-900">{{ $currencySymbol }}{{ number_format((float) $bill->grand_total, 2) }}</span>
                    </div>
                    <div class="text-xs md:text-sm text-slate-500 md:col-span-2">{{ $bill->bill_date->format('d M Y') }}</div>
                    <div class="text-sm text-slate-800 md:col-span-3 truncate">
                        {{ $bill->customer_name ?: 'Cash customer' }}
                        <span class="text-xs text-slate-400">· {{ $bill->items_count }} {{ Str::plural('item', $bill->items_count) }}</span>
                    </div>
                    <div class="hidden md:block text-sm text-slate-600 md:col-span-2 truncate">{{ $bill->user->name ?? '—' }}</div>
                    <div class="hidden md:block text-right font-mono font-bold text-slate-900 md:col-span-2">{{ $currencySymbol }}{{ number_format((float) $bill->grand_total, 2) }}</div>
                    <div class="md:col-span-1 md:text-right mt-1 md:mt-0">
                        @if($bill->isCancelled())
                            <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-red-50 text-red-700">Cancelled</span>
                        @elseif($bill->is_gst_bill)
                            <span class="inline-flex px-2 py-0.5 rounded text-xs font-medium bg-blue-50 text-blue-700">GST</span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="py-12 text-center">
                    <p class="text-slate-400 text-sm">No bills found.</p>
                    <a href="{{ route('bills.create') }}" class="inline-block mt-2 text-sm font-semibold text-blue-600 hover:underline">Make the first bill</a>
                </div>
            @endforelse
        </div>
    </div>

    <div>{{ $bills->links() }}</div>
</div>
@endsection
