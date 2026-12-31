<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Roles created by the system seeder. Protected from deletion
     * (but not from having their permissions edited) so the app can
     * never end up with zero usable administrative role.
     */
    private const PROTECTED_ROLES = ['Admin'];

    public function index(Request $request): View
    {
        $query = Role::withCount(['permissions', 'users']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $roles = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('roles.index', compact('roles'));
    }

    public function create(): View
    {
        $permissionGroups = $this->groupedPermissions();

        return view('roles.create', compact('permissionGroups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function show(Role $role): RedirectResponse
    {
        return redirect()->route('roles.edit', $role);
    }

    public function edit(Role $role): View
    {
        $permissionGroups = $this->groupedPermissions();
        $role->load('permissions');

        return view('roles.edit', compact('role', 'permissionGroups'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        if (in_array($role->name, self::PROTECTED_ROLES, true) && $validated['name'] !== $role->name) {
            return back()
                ->withInput()
                ->with('error', "The \"{$role->name}\" role cannot be renamed.");
        }

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, self::PROTECTED_ROLES, true)) {
            return back()->with('error', "The \"{$role->name}\" role cannot be deleted.");
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Cannot delete a role that is still assigned to users.');
        }

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role deleted successfully.');
    }

    /**
     * Permissions grouped by their module prefix (e.g. "sales.view",
     * "sales.create" -> group "sales"), for a checkbox-grid UI.
     *
     * @return SupportCollection<string, Collection<int, Permission>>
     */
    private function groupedPermissions(): SupportCollection
    {
        return Permission::orderBy('name')
            ->get()
            ->groupBy(function (Permission $permission) {
                return str_contains($permission->name, '.')
                    ? explode('.', $permission->name)[0]
                    : 'general';
            });
    }
}
