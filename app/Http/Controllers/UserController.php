<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::when($search, function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            })
            ->when($role, fn($q) => $q->where('role', $role))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users', 'search', 'role', 'status'));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $admin = Auth::user();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => $validated['status'],
        ]);

        ActivityLog::record(
            action: 'user_created',
            entityType: 'User',
            entityId: $user->id,
            description: "User '{$user->name}' ({$user->email}, role: {$user->role}) created by {$admin->name}."
        );

        return redirect()->route('users.index')
            ->with('success', "User '{$user->name}' created successfully.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $admin = Auth::user();

        // Prevent admin from revoking their own admin role or deactivating themselves
        if ($admin->id === $user->id) {
            if ($validated['role'] !== 'admin' || $validated['status'] !== 'active') {
                return back()->withErrors(['error' => 'You cannot change your own role from admin or deactivate yourself.']);
            }
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        ActivityLog::record(
            action: 'user_updated',
            entityType: 'User',
            entityId: $user->id,
            description: "User '{$user->name}' ({$user->email}) updated by {$admin->name}."
        );

        return redirect()->route('users.index')
            ->with('success', "User '{$user->name}' updated successfully.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $admin = Auth::user();

        if ($admin->id === $user->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $name = $user->name;
        $id = $user->id;
        $user->delete();

        ActivityLog::record(
            action: 'user_deleted',
            entityType: 'User',
            entityId: $id,
            description: "User '{$name}' (ID: {$id}) deleted by {$admin->name}."
        );

        return redirect()->route('users.index')
            ->with('success', "User '{$name}' deleted successfully.");
    }
}

