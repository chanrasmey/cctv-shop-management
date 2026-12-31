<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Modules covered by the ERP. Each gets a standard
     * view/create/edit/delete permission set.
     */
    private const MODULES = [
        'categories',
        'brands',
        'units',
        'suppliers',
        'customers',
        'products',
        'purchases',
        'purchase-returns',
        'sales',
        'sales-returns',
        'stock-adjustments',
        'services',
        'technicians',
        'quotations',
        'installation-jobs',
        'service-tickets',
        'maintenance-schedules',
        'reports',
    ];

    private const ACTIONS = ['view', 'create', 'edit', 'delete'];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::MODULES as $module) {
            foreach (self::ACTIONS as $action) {
                Permission::firstOrCreate(['name' => "{$module}.{$action}", 'guard_name' => 'web']);
            }
        }

        // System-level permissions not tied to a single business module.
        foreach (['settings.manage', 'users.manage', 'roles.manage'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $allPermissions = Permission::all();

        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->syncPermissions($allPermissions);

        $manager = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $manager->syncPermissions(
            $allPermissions->reject(fn (Permission $permission) => in_array($permission->name, [
                'users.manage',
                'roles.manage',
                'settings.manage',
            ]))
        );

        $cashier = Role::firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);
        $cashier->syncPermissions(
            $allPermissions->filter(fn (Permission $permission) => str_starts_with($permission->name, 'sales.')
                || str_starts_with($permission->name, 'sales-returns.')
                || $permission->name === 'customers.view'
                || $permission->name === 'customers.create'
                || $permission->name === 'products.view'
            )
        );

        // Give every pre-existing user the Admin role so nobody is
        // locked out of the system the first time this seeder runs
        // against an already-populated database.
        User::query()->each(function (User $user) use ($admin) {
            if (! $user->hasAnyRole(Role::all())) {
                $user->assignRole($admin);
            }
        });
    }
}
