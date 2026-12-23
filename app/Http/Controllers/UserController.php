<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserPasswordRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::when($search, function ($q) use ($search) {
            $q->where(function ($inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        })
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($status, fn ($q) => $q->where('status', $status))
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

    /**
     * Set a new password for a user and sign them out of every other device.
     */
    public function updatePassword(UpdateUserPasswordRequest $request, User $user): RedirectResponse
    {
        $admin = Auth::user();

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        ActivityLog::record(
            action: 'user_password_changed',
            entityType: 'User',
            entityId: $user->id,
            description: "Password of '{$user->name}' ({$user->email}) changed by {$admin->name}."
        );

        return redirect()->route('users.index')
            ->with('success', "Password of '{$user->name}' updated. They must use the new password from now on.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $admin = Auth::user();

        if ($admin->id === $user->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        // Bills and stock history must keep showing who made them, so such users are deactivated instead.
        if ($user->bills()->exists() || $user->stockHistories()->exists()) {
            return back()->withErrors([
                'error' => "'{$user->name}' has bills or stock history, so the account cannot be deleted. Edit the user and set the status to Inactive instead.",
            ]);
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
