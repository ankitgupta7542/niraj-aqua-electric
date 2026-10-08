@extends('layouts.app', [
    'title' => 'Activity Audit',
    'pageHeading' => 'System Activity & Audit Log',
    'pageSubheading' => 'Track owner and storekeeper actions, price adjustments, stock edits and login activities.'
])

@section('content')
<div class="space-y-6">
    <!-- Filter bar -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
        <form action="{{ route('activity-logs.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs sm:text-sm">
            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Search Description</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Filter description..."
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Staff Member</label>
                <select name="user_id" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Staff</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $userId == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Action</label>
                <select name="action" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All Actions</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ $act }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">From Date</label>
                <input type="date" name="from_date" value="{{ $fromDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>
        </form>

        @if($search || $userId || $action || $fromDate)
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Filters active</span>
                <a href="{{ route('activity-logs.index') }}" class="text-blue-600 hover:underline font-semibold">
                    Clear filters
                </a>
            </div>
        @endif
    </div>

    <!-- Logs Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[11px] font-bold">
                        <th class="py-3 px-4">Timestamp</th>
                        <th class="py-3 px-4">User</th>
                        <th class="py-3 px-4">Action</th>
                        <th class="py-3 px-4">Target Entity</th>
                        <th class="py-3 px-4">Description</th>
                        <th class="py-3 px-4 text-right">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ $log->created_at->format('d M Y, h:i A') }}
                                <span class="block text-[10px] text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold text-slate-900">
                                {{ $log->user->name ?? 'System' }}
                                @if($log->user)
                                    <span class="block text-[10px] text-slate-400 font-normal capitalize">({{ $log->user->role }})</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs">
                                <span class="font-mono bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-[11px]">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs font-medium text-slate-700">
                                {{ $log->entity_type ? $log->entity_type . ($log->entity_id ? ' #' . $log->entity_id : '') : '-' }}
                            </td>
                            <td class="py-3 px-4 text-xs text-slate-800 max-w-md">
                                {{ $log->description }}
                            </td>
                            <td class="py-3 px-4 text-right text-xs font-mono text-slate-400">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 text-xs">
                                No activity records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $logs->links() }}
    </div>
</div>
@endsection

