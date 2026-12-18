@extends('layouts.app', [
    'title' => 'Add Staff Member',
    'pageHeading' => 'Add Staff Member',
])

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-900 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Back to Users</span>
        </a>
    </div>

    <form action="{{ route('users.store') }}" method="POST" class="bg-white rounded-xl border border-slate-200 p-4 sm:p-6 space-y-4">
        @csrf

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name <span class="text-red-500">*</span></label>
            <input type="text" name="name" required value="{{ old('name') }}"
                placeholder="e.g. Ramesh Kumar"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address <span class="text-red-500">*</span></label>
            <input type="email" name="email" required value="{{ old('email') }}"
                placeholder="e.g. ramesh@store.com"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
            <input type="text" name="phone" value="{{ old('phone') }}"
                placeholder="e.g. 9876543210"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Password <span class="text-red-500">*</span></label>
            <x-password-input name="password" required autocomplete="new-password"
                placeholder="Minimum 8 characters" minlength="8"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600" />
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
            <x-password-input name="password_confirmation" required autocomplete="new-password"
                placeholder="Type the same password again" minlength="8"
                class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
                <select name="role" required
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                    <option value="storekeeper" {{ old('role') === 'storekeeper' ? 'selected' : '' }}>Storekeeper (Restricted)</option>
                    <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin (Full Control)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status <span class="text-red-500">*</span></label>
                <select name="status" required
                    class="w-full text-sm rounded-lg border border-slate-300 px-3 py-2.5 text-slate-900 focus:ring-1 focus:ring-blue-600 focus:border-blue-600">
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive (Blocked)</option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <a href="{{ route('users.index') }}"
                class="px-4 py-2 border border-slate-300 text-slate-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="submit"
                class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition shadow-sm">
                Create User
            </button>
        </div>
    </form>
</div>
@endsection

