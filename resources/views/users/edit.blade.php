@extends('layouts.app', [
    'title' => 'Edit Staff Member',
    'pageHeading' => 'Edit Staff Member',
])

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Back to Users</span>
        </a>
    </div>

    <form action="{{ route('users.update', $user) }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" required value="{{ old('name', $user->name) }}"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-red-500">*</span></label>
            <input type="email" name="email" required value="{{ old('email', $user->email) }}"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
                <select name="role" required {{ auth()->id() === $user->id ? 'disabled' : '' }}
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                    <option value="storekeeper" {{ old('role', $user->role) === 'storekeeper' ? 'selected' : '' }}>Storekeeper (Restricted)</option>
                    <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin (Full Control)</option>
                </select>
                @if(auth()->id() === $user->id)
                    <input type="hidden" name="role" value="{{ $user->role }}">
                    <p class="text-[10px] text-slate-400 mt-1">You cannot change your own role.</p>
                @endif
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-red-500">*</span></label>
                <select name="status" required {{ auth()->id() === $user->id ? 'disabled' : '' }}
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                    <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $user->status) === 'inactive' ? 'selected' : '' }}>Inactive (Blocked)</option>
                </select>
                @if(auth()->id() === $user->id)
                    <input type="hidden" name="status" value="{{ $user->status }}">
                    <p class="text-[10px] text-slate-400 mt-1">You cannot deactivate yourself.</p>
                @endif
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <a href="{{ route('users.index') }}"
                class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit"
                class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition shadow-sm">
                Update User
            </button>
        </div>
    </form>

    <form id="password" action="{{ route('users.password.update', $user) }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4 scroll-mt-20">
        @csrf
        @method('PUT')

        <div>
            <h2 class="text-sm font-bold text-slate-900">Change Password</h2>
            <p class="text-xs text-slate-500 mt-0.5">Set a new password for {{ $user->name }}. They will be signed out of other devices and must log in with the new password.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">New Password <span class="text-red-500">*</span></label>
            <x-password-input name="password" required autocomplete="new-password"
                placeholder="Minimum 8 characters" minlength="8"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600" />
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password <span class="text-red-500">*</span></label>
            <x-password-input name="password_confirmation" required autocomplete="new-password"
                placeholder="Type the same password again" minlength="8"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600" />
        </div>

        <div class="flex justify-end pt-3 border-t border-slate-100">
            <button type="submit"
                class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-semibold transition shadow-sm">
                Change Password
            </button>
        </div>
    </form>
</div>
@endsection

