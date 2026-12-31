<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function seedRolesAndPermissions(): void
{
    (new RolesAndPermissionsSeeder)->run();
}

test('an admin can view the users index page', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->get(route('users.index'));

    $response->assertOk();
});

test('a non-admin without users.manage permission cannot access user management', function () {
    seedRolesAndPermissions();

    $cashier = User::factory()->create();
    $cashier->assignRole('Cashier');

    $response = $this->actingAs($cashier)->get(route('users.index'));

    $response->assertForbidden();
});

test('an admin can create a user with a role assigned', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Jane Cashier',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'is_active' => '1',
        'roles' => ['Cashier'],
    ]);

    $response->assertRedirect(route('users.index'));

    $user = User::where('email', 'jane@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('Cashier'))->toBeTrue()
        ->and($user->is_active)->toBeTrue();
});

test('creating a user requires a unique email and a confirmed password', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create(['email' => 'existing@example.com']);
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Dup',
        'email' => 'existing@example.com',
        'password' => 'password123',
        'password_confirmation' => 'mismatch',
    ]);

    $response->assertSessionHasErrors(['email', 'password']);
});

test('an admin can update a user without changing the password', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $target = User::factory()->create(['name' => 'Old Name']);
    $target->assignRole('Cashier');
    $originalHash = $target->password;

    $response = $this->actingAs($admin)->put(route('users.update', $target), [
        'name' => 'New Name',
        'email' => $target->email,
        'roles' => ['Manager'],
    ]);

    $response->assertRedirect(route('users.index'));

    $target->refresh();

    expect($target->name)->toBe('New Name')
        ->and($target->password)->toBe($originalHash)
        ->and($target->hasRole('Manager'))->toBeTrue()
        ->and($target->hasRole('Cashier'))->toBeFalse();
});

test('a user cannot delete their own account', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->delete(route('users.destroy', $admin));

    $response->assertRedirect();
    expect(User::find($admin->id))->not->toBeNull();
});

test('the last remaining admin cannot be deleted, even by someone else with users.manage permission', function () {
    seedRolesAndPermissions();

    // Only Admins normally reach this route, and a lone Admin trying
    // to delete themself is already blocked by the self-delete guard.
    // The last-admin guard matters when a *different* role has been
    // separately granted the users.manage permission.
    $hrRole = Role::create(['name' => 'HR', 'guard_name' => 'web']);
    $hrRole->givePermissionTo('users.manage');

    $hrUser = User::factory()->create();
    $hrUser->assignRole('HR');

    $onlyAdmin = User::factory()->create();
    $onlyAdmin->assignRole('Admin');

    $response = $this->actingAs($hrUser)->delete(route('users.destroy', $onlyAdmin));

    $response->assertRedirect();
    expect(User::find($onlyAdmin->id))->not->toBeNull();
});

test('the last remaining admin cannot have their Admin role removed', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $anotherAdmin = User::factory()->create();
    $anotherAdmin->assignRole('Admin');

    $response = $this->actingAs($anotherAdmin)->put(route('users.update', $anotherAdmin), [
        'name' => $anotherAdmin->name,
        'email' => $anotherAdmin->email,
        'roles' => [],
    ]);

    // With two admins, removing one's Admin role is allowed.
    $anotherAdmin->refresh();
    expect($anotherAdmin->hasRole('Admin'))->toBeFalse();

    // Now the "admin" user is the only Admin left - protect them.
    $response = $this->actingAs($admin)->put(route('users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'roles' => [],
    ]);

    $admin->refresh();
    expect($admin->hasRole('Admin'))->toBeTrue();
});

test('a deactivated user cannot log in', function () {
    seedRolesAndPermissions();

    $user = User::factory()->create([
        'password' => 'password123',
        'is_active' => false,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertSessionHasErrors();
    $this->assertGuest();
});

test('an active user can still log in normally', function () {
    seedRolesAndPermissions();

    $user = User::factory()->create([
        'password' => 'password123',
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('an admin can create a role with specific permissions', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->post(route('roles.store'), [
        'name' => 'Warehouse Staff',
        'permissions' => ['products.view', 'products.edit'],
    ]);

    $response->assertRedirect(route('roles.index'));

    $role = Role::where('name', 'Warehouse Staff')->first();

    expect($role)->not->toBeNull()
        ->and($role->hasPermissionTo('products.view'))->toBeTrue()
        ->and($role->hasPermissionTo('products.delete'))->toBeFalse();
});

test('the Admin role cannot be deleted', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $adminRole = Role::where('name', 'Admin')->first();

    $response = $this->actingAs($admin)->delete(route('roles.destroy', $adminRole));

    $response->assertRedirect();
    expect(Role::where('name', 'Admin')->exists())->toBeTrue();
});

test('the Admin role cannot be renamed', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $adminRole = Role::where('name', 'Admin')->first();

    $this->actingAs($admin)->put(route('roles.update', $adminRole), [
        'name' => 'SuperAdmin',
        'permissions' => [],
    ]);

    expect(Role::where('name', 'Admin')->exists())->toBeTrue();
});

test('a role still assigned to users cannot be deleted', function () {
    seedRolesAndPermissions();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $cashier = User::factory()->create();
    $cashier->assignRole('Cashier');

    $cashierRole = Role::where('name', 'Cashier')->first();

    $response = $this->actingAs($admin)->delete(route('roles.destroy', $cashierRole));

    $response->assertRedirect();
    expect(Role::where('name', 'Cashier')->exists())->toBeTrue();
});

test('users management menu link is wired to a real route', function () {
    expect(route('users.index'))->toContain('/users')
        ->and(route('roles.index'))->toContain('/roles');
});
