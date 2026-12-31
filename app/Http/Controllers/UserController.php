<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Number of Admin-role users who can actually log in right now.
     * An Admin account that's already deactivated provides no real
     * safety net, so it must not count toward "there's still an
     * admin left".
     */
    private function activeAdminCount(): int
    {
        return User::role('Admin')->where('is_active', true)->count();
    }

    public function index(Request $request): View
    {
        $query = User::with('roles')->withCount('roles');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->latest()->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        $user->syncRoles($validated['roles'] ?? []);

        return redirect()
            ->route('users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user): RedirectResponse
    {
        return redirect()->route('users.edit', $user);
    }

    public function edit(User $user): View
    {
        $roles = Role::orderBy('name')->get();
        $user->load('roles');

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        /*
         * A user can never deactivate their own account - that would
         * lock them out with no one left to reactivate them if they
         * were the last admin logged in.
         */
        $requestedActive = $request->boolean('is_active', true);

        $isActive = $user->id === Auth::id()
            ? true
            : $requestedActive;

        /*
         * Separately: deactivating *someone else's* account is also
         * blocked if doing so would leave zero active Admins able to
         * log in and fix it. An already-inactive Admin doesn't count
         * as a safety net, so this checks active admins specifically,
         * not just admins.
         */
        if (
            $user->id !== Auth::id()
            && ! $requestedActive
            && $user->is_active
            && $user->hasRole('Admin')
            && $this->activeAdminCount() <= 1
        ) {
            return back()
                ->withInput()
                ->with('error', 'Cannot deactivate the last remaining active administrator.');
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $isActive,
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        /*
         * Prevent removing the last remaining active Admin's own
         * Admin role, which would leave nobody able to manage
         * users/roles.
         */
        $newRoles = $validated['roles'] ?? [];

        if (
            $user->hasRole('Admin')
            && ! in_array('Admin', $newRoles, true)
            && $user->is_active
            && $this->activeAdminCount() <= 1
        ) {
            return back()
                ->withInput()
                ->with('error', 'Cannot remove the Admin role from the last remaining active administrator.');
        }

        $user->syncRoles($newRoles);

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->is_active && $user->hasRole('Admin') && $this->activeAdminCount() <= 1) {
            return back()->with('error', 'Cannot delete the last remaining active administrator.');
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}
