@extends('layouts.app', [
    'title' => 'Stock History',
    'pageHeading' => 'Stock Movement History',
    'pageSubheading' => 'Full audit trail of all additions, subtractions and manual inventory adjustments.'
])

@section('content')
<div class="space-y-6">
    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
        <form action="{{ route('inventory.history') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3 text-xs sm:text-sm">
            <!-- Product Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Product</label>
                <select name="product_id" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>
                            {{ $p->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- User / Staff Filter -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Staff Member</label>
                <select name="user_id" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Staff</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $userId == $u->id ? 'selected' : '' }}>
                            {{ $u->name }} ({{ $u->role }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Action Type -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Action Type</label>
                <select name="type" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Action Types</option>
                    <option value="Stock Added" {{ $type === 'Stock Added' ? 'selected' : '' }}>Stock Added (+)</option>
                    <option value="Stock Removed" {{ $type === 'Stock Removed' ? 'selected' : '' }}>Stock Removed (-)</option>
                    <option value="Manual Adjustment" {{ $type === 'Manual Adjustment' ? 'selected' : '' }}>Manual Adjustment (=)</option>
                </select>
            </div>

            <!-- From Date -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>

            <!-- To Date -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">To Date</label>
                <input type="date" name="to_date" value="{{ $toDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>
        </form>

        @if($productId || $userId || $type || $fromDate || $toDate)
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500 font-medium">Filtered history view</span>
                <a href="{{ route('inventory.history') }}" class="text-blue-600 hover:underline font-semibold">
                    Clear all filters
                </a>
            </div>
        @endif
    </div>

    <!-- History Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[11px] font-bold">
                        <th class="py-3 px-4">Date & Time</th>
                        <th class="py-3 px-4">Product</th>
                        <th class="py-3 px-4">Staff / User</th>
                        <th class="py-3 px-4">Action</th>
                        <th class="py-3 px-4 text-center">Previous</th>
                        <th class="py-3 px-4 text-center">Quantity Changed</th>
                        <th class="py-3 px-4 text-center">New Balance</th>
                        <th class="py-3 px-4">Reason / Note</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($histories as $history)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ $history->created_at->format('d M Y, h:i A') }}
                                <div class="text-[10px] text-slate-400">{{ $history->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="py-3 px-4 max-w-xs">
                                <a href="{{ route('products.show', $history->product_id) }}" class="font-bold text-slate-900 hover:text-blue-600 block leading-tight">
                                    {{ $history->product->name ?? 'Deleted Product' }}
                                </a>
                                @if($history->product)
                                    <span class="text-xs text-slate-500 font-mono">SKU: {{ $history->product->sku }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold text-slate-800">
                                {{ $history->user->name ?? 'System' }}
                                @if($history->user)
                                    <span class="block text-[10px] text-slate-400 font-normal capitalize">({{ $history->user->role }})</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $history->type === 'Stock Added' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($history->type === 'Stock Removed' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-slate-100 text-slate-800 border border-slate-200') }}">
                                    {{ $history->type }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-slate-600">
                                {{ $history->previous_quantity }} pcs
                            </td>
                            <td class="py-3 px-4 text-center font-mono font-extrabold text-sm {{ $history->quantity_changed > 0 ? 'text-emerald-700' : ($history->quantity_changed < 0 ? 'text-red-700' : 'text-slate-700') }}">
                                {{ $history->quantity_changed > 0 ? '+' : '' }}{{ $history->quantity_changed }} pcs
                            </td>
                            <td class="py-3 px-4 text-center font-mono font-extrabold text-sm text-slate-900">
                                {{ $history->new_quantity }} pcs
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-700 max-w-xs">
                                {{ $history->reason ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                                No stock history entries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $histories->links() }}
    </div>
</div>
@endsection

