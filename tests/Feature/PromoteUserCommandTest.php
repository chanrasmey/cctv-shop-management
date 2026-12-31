<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('user:promote assigns a role to an existing user by email', function () {
    (new RolesAndPermissionsSeeder)->run();

    $user = User::factory()->create(['email' => 'owner@example.com']);

    expect($user->hasRole('Admin'))->toBeFalse();

    $this->artisan('user:promote', ['email' => 'owner@example.com'])
        ->assertSuccessful();

    expect($user->fresh()->hasRole('Admin'))->toBeTrue();
});

test('user:promote can assign a non-default role via --role', function () {
    (new RolesAndPermissionsSeeder)->run();

    $user = User::factory()->create(['email' => 'cashier@example.com']);

    $this->artisan('user:promote', ['email' => 'cashier@example.com', '--role' => 'Cashier'])
        ->assertSuccessful();

    expect($user->fresh()->hasRole('Cashier'))->toBeTrue();
});

test('user:promote fails clearly for an unknown email', function () {
    (new RolesAndPermissionsSeeder)->run();

    $this->artisan('user:promote', ['email' => 'nobody@example.com'])
        ->assertFailed();
});

test('user:promote fails clearly if the seeder has not been run yet', function () {
    $user = User::factory()->create(['email' => 'owner@example.com']);

    // No seeder run - the Admin role does not exist in the DB yet.
    $this->artisan('user:promote', ['email' => 'owner@example.com'])
        ->assertFailed();
});

test('promoting via command grants access reflected in a fresh request', function () {
    (new RolesAndPermissionsSeeder)->run();

    $user = User::factory()->create(['email' => 'owner@example.com']);

    $this->artisan('user:promote', ['email' => 'owner@example.com'])->assertSuccessful();

    // Note: we deliberately don't also assert the menu was hidden
    // *before* promotion in this same test. Laravel's HTTP testing
    // helpers reuse one already-booted app container across multiple
    // $this->get() calls in a single test method, which does not
    // match how a real PHP-FPM request boots fully fresh each time -
    // chaining a "before" and "after" request here would test an
    // artifact of the test harness, not real behaviour. The "menu is
    // hidden with no role" case is already covered by the dedicated
    // test in UserRoleManagementTest.php.
    $response = $this->actingAs($user->fresh())->get(route('dashboard'));
    $html = $response->getContent();

    expect(str_contains($html, route('users.index')))->toBeTrue()
        ->and(str_contains($html, route('roles.index')))->toBeTrue();
});
