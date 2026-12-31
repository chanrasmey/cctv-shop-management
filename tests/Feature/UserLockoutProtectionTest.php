<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

test('user:activate reactivates a deactivated account', function () {
    $user = User::factory()->create(['email' => 'locked@example.com', 'is_active' => false]);

    $this->artisan('user:activate', ['email' => 'locked@example.com'])
        ->assertSuccessful();

    expect($user->fresh()->is_active)->toBeTrue();
});

test('user:activate is a no-op success if the account is already active', function () {
    $user = User::factory()->create(['email' => 'active@example.com', 'is_active' => true]);

    $this->artisan('user:activate', ['email' => 'active@example.com'])
        ->assertSuccessful();

    expect($user->fresh()->is_active)->toBeTrue();
});

test('user:activate fails clearly for an unknown email', function () {
    $this->artisan('user:activate', ['email' => 'nobody@example.com'])
        ->assertFailed();
});

test('deactivating the last active admin is blocked even when done by someone else with users.manage permission', function () {
    (new RolesAndPermissionsSeeder)->run();

    $hrRole = Role::create(['name' => 'HR', 'guard_name' => 'web']);
    $hrRole->givePermissionTo('users.manage');
    $hrUser = User::factory()->create();
    $hrUser->assignRole('HR');

    $onlyAdmin = User::factory()->create(['is_active' => true]);
    $onlyAdmin->assignRole('Admin');

    $response = $this->actingAs($hrUser)->put(route('users.update', $onlyAdmin), [
        'name' => $onlyAdmin->name,
        'email' => $onlyAdmin->email,
        'is_active' => '0',
        'roles' => ['Admin'],
    ]);

    $response->assertRedirect();
    expect($onlyAdmin->fresh()->is_active)->toBeTrue();
});

test('deactivating an admin is allowed when another active admin remains', function () {
    (new RolesAndPermissionsSeeder)->run();

    $admin1 = User::factory()->create();
    $admin1->assignRole('Admin');

    $admin2 = User::factory()->create(['is_active' => true]);
    $admin2->assignRole('Admin');

    $response = $this->actingAs($admin1)->put(route('users.update', $admin2), [
        'name' => $admin2->name,
        'email' => $admin2->email,
        'is_active' => '0',
        'roles' => ['Admin'],
    ]);

    $response->assertRedirect(route('users.index'));
    expect($admin2->fresh()->is_active)->toBeFalse();
});

test('an already-inactive admin does not count toward the active admin safety net', function () {
    (new RolesAndPermissionsSeeder)->run();

    $activeAdmin = User::factory()->create(['is_active' => true]);
    $activeAdmin->assignRole('Admin');

    $inactiveAdmin = User::factory()->create(['is_active' => false]);
    $inactiveAdmin->assignRole('Admin');

    // Only one ACTIVE admin exists (the inactive one shouldn't save it).
    // Some other admin-capable actor tries to delete the sole active admin.
    $hrRole = Role::create(['name' => 'HR', 'guard_name' => 'web']);
    $hrRole->givePermissionTo('users.manage');
    $hrUser = User::factory()->create();
    $hrUser->assignRole('HR');

    $response = $this->actingAs($hrUser)->delete(route('users.destroy', $activeAdmin));

    $response->assertRedirect();
    expect(User::find($activeAdmin->id))->not->toBeNull();
});
