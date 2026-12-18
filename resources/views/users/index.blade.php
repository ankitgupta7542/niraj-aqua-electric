@extends('layouts.app', [
    'title' => 'Users & Staff',
    'pageHeading' => 'Users & Staff',
])

@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <form action="{{ route('users.index') }}" method="GET" class="flex gap-2 w-full sm:max-w-md">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search name, email, phone..."
                class="flex-1 min-w-0 text-sm bg-white border border-slate-300 rounded-lg py-2 px-3 text-slate-800 focus:outline-none focus:ring-1 focus:ring-blue-600">
            <button type="submit" class="px-3 py-2 bg-slate-800 text-white rounded-lg text-sm font-semibold hover:bg-slate-700 shrink-0">Search</button>
        </form>

        <a href="{{ route('users.create') }}"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg text-sm transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add User
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="hidden md:grid grid-cols-12 gap-3 px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
            <div class="col-span-4">User</div>
            <div class="col-span-2">Phone</div>
            <div class="col-span-3">Role &amp; Status</div>
            <div class="col-span-3 text-right">Actions</div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($users as $user)
                <div class="px-4 py-3 grid grid-cols-12 gap-x-3 gap-y-2 items-center">
                    <div class="col-span-12 md:col-span-4 min-w-0">
                        <p class="font-semibold text-slate-900">
                            {{ $user->name }}
                            @if(auth()->id() === $user->id)
                                <span class="ml-1 text-[10px] text-blue-600 font-medium bg-blue-50 px-1.5 py-0.5 rounded">You</span>
                            @endif
                        </p>
                        <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                    </div>

                    <div class="col-span-12 md:col-span-2 text-xs text-slate-600 font-mono {{ $user->phone ? '' : 'hidden md:block' }}">
                        {{ $user->phone ?? '—' }}
                    </div>

                    <div class="col-span-12 md:col-span-3 flex flex-wrap gap-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $user->isAdmin() ? 'bg-amber-100 text-amber-900' : 'bg-blue-100 text-blue-900' }}">
                            {{ $user->isAdmin() ? 'Owner / Admin' : 'Storekeeper' }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $user->isActive() ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                            {{ ucfirst($user->status) }}
                        </span>
                    </div>

                    <div class="col-span-12 md:col-span-3 flex items-center gap-2 md:justify-end">
                        <a href="{{ route('users.edit', $user) }}"
                            class="flex-1 md:flex-none text-center px-3 py-2 md:py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg md:rounded-md text-sm md:text-xs font-medium">
                            Edit
                        </a>
                        <a href="{{ route('users.edit', $user) }}#password"
                            class="flex-1 md:flex-none text-center px-3 py-2 md:py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg md:rounded-md text-sm md:text-xs font-medium">
                            Password
                        </a>
                        @if(auth()->id() !== $user->id)
                            <form action="{{ route('users.destroy', $user) }}" method="POST" class="flex-1 md:flex-none"
                                onsubmit="return confirm(@js("Delete user '{$user->name}'?"));">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="w-full px-3 py-2 md:py-1 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg md:rounded-md text-sm md:text-xs font-medium">
                                    Delete
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="py-10 text-center text-slate-400 text-sm">No users found.</p>
            @endforelse
        </div>
    </div>

    <div>
        {{ $users->links() }}
    </div>
</div>
@endsection
