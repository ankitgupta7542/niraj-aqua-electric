@extends('layouts.app', [
    'title' => 'Activity Audit',
    'pageHeading' => 'Activity Log',
])

@section('content')
<div class="space-y-4">
    <!-- Filters -->
    <div class="bg-white rounded-xl p-3 sm:p-4 border border-slate-200">
        <form action="{{ route('activity-logs.index') }}" method="GET" class="grid grid-cols-2 md:grid-cols-5 gap-2 sm:gap-3 text-sm">
            <div class="col-span-2 md:col-span-1">
                <label for="log-search" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Search</label>
                <input id="log-search" type="search" name="search" value="{{ $search }}" placeholder="Search description..."
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>

            <div>
                <label for="log-user" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">User</label>
                <select id="log-user" name="user_id" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All users</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" @selected($userId == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="log-action" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Action</label>
                <select id="log-action" name="action" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
                    <option value="">All actions</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" @selected($action === $act)>{{ str_replace('_', ' ', $act) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="log-from" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">From date</label>
                <input id="log-from" type="date" name="from_date" value="{{ $fromDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>

            <div>
                <label for="log-to" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">To date</label>
                <input id="log-to" type="date" name="to_date" value="{{ $toDate }}" onchange="this.form.submit()"
                    class="w-full bg-white border border-slate-300 rounded-lg py-2 px-2.5 text-slate-800 focus:ring-1 focus:ring-blue-600">
            </div>
        </form>

        @if($search || $userId || $action || $fromDate || $toDate)
            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">Filtered log</span>
                <a href="{{ route('activity-logs.index') }}" class="text-blue-600 hover:underline font-semibold">Clear all</a>
            </div>
        @endif
    </div>

    <!-- Log list -->
    <div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-100 overflow-hidden">
        @forelse($logs as $log)
            <div class="px-4 py-3 space-y-1">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                    <span class="font-semibold text-slate-900">{{ $log->user->name ?? 'System' }}</span>
                    <span class="font-mono bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded text-[11px]">{{ str_replace('_', ' ', $log->action) }}</span>
                    <span class="text-slate-400 ml-auto whitespace-nowrap" title="{{ $log->ip_address }}">{{ $log->created_at->format('d M Y, h:i A') }}</span>
                </div>
                <p class="text-sm text-slate-700 break-words">{{ $log->description }}</p>
            </div>
        @empty
            <p class="py-12 text-center text-slate-400 text-sm">No activity records found.</p>
        @endforelse
    </div>

    <div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
