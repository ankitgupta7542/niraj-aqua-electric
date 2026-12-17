@extends('layouts.app', [
    'title' => 'Stock History',
    'pageHeading' => 'Stock History',
])

@section('content')
<div class="space-y-4">
    <!-- Filters -->
    <div class="bg-white rounded-xl p-3 sm:p-4 border border-slate-200">
        <form action="{{ route('inventory.history') }}" method="GET" class="grid grid-cols-2 md:grid-cols-5 gap-2 sm:gap-3 text-sm">
            <div class="col-span-2 md:col-span-1">
                <label for="filter-product" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Product</label>
                <select id="filter-product" name="product_id" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" @selected($productId == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-user" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Staff</label>
                <select id="filter-user" name="user_id" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All staff</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected($userId == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-type" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Action</label>
                <select id="filter-type" name="type" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All actions</option>
                    <option value="Stock Added" @selected($type === 'Stock Added')>Added (+)</option>
                    <option value="Stock Removed" @selected($type === 'Stock Removed')>Removed (−)</option>
                    <option value="Manual Adjustment" @selected($type === 'Manual Adjustment')>Set count (=)</option>
                </select>
            </div>

            <div>
                <label for="filter-from" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">From</label>
                <input id="filter-from" type="date" name="from_date" value="{{ $fromDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>

            <div>
                <label for="filter-to" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">To</label>
                <input id="filter-to" type="date" name="to_date" value="{{ $toDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>
        </form>

        @if($productId || $userId || $type || $fromDate || $toDate)
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Filtered history</span>
                <a href="{{ route('inventory.history') }}" class="text-blue-600 hover:underline font-semibold">Clear all</a>
            </div>
        @endif
    </div>

    <!-- History list -->
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="hidden md:grid grid-cols-12 gap-3 px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
            <div class="col-span-2">Date</div>
            <div class="col-span-4">Product</div>
            <div class="col-span-2">By</div>
            <div class="col-span-2">Reason</div>
            <div class="col-span-2 text-right">Change</div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($histories as $history)
                <div class="px-4 py-3 grid grid-cols-12 gap-x-3 gap-y-1 md:items-center text-sm">
                    <div class="col-span-12 md:col-span-2 order-3 md:order-none text-xs text-slate-500">
                        {{ $history->created_at->format('d M Y, h:i A') }}
                    </div>

                    <div class="col-span-8 md:col-span-4 order-1 md:order-none min-w-0">
                        <a href="{{ route('products.show', $history->product_id) }}" class="font-semibold text-slate-900 hover:text-blue-600 leading-snug">
                            {{ $history->product->name ?? 'Deleted Product' }}
                        </a>
                        <p class="text-xs text-slate-500">{{ $history->type }}</p>
                    </div>

                    <div class="col-span-12 md:col-span-2 order-4 md:order-none text-xs text-slate-700">
                        <span class="md:hidden text-slate-400">By </span>{{ $history->user->name ?? 'System' }}
                    </div>

                    <div class="col-span-12 md:col-span-2 order-5 md:order-none text-xs text-slate-600 italic break-words">
                        {{ $history->reason ?? '—' }}
                    </div>

                    <div class="col-span-4 md:col-span-2 order-2 md:order-none text-right">
                        <span class="font-mono font-bold {{ $history->quantity_changed > 0 ? 'text-emerald-700' : ($history->quantity_changed < 0 ? 'text-red-700' : 'text-slate-700') }}">
                            {{ $history->quantity_changed > 0 ? '+' : '' }}{{ $history->quantity_changed }}
                        </span>
                        <p class="text-[11px] text-slate-400 font-mono">{{ $history->previous_quantity }} → {{ $history->new_quantity }}</p>
                    </div>
                </div>
            @empty
                <p class="py-12 text-center text-slate-400 text-sm">No stock history found.</p>
            @endforelse
        </div>
    </div>

    <div>
        {{ $histories->links() }}
    </div>
</div>
@endsection
