<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('dashboard stat tiles render without truncated labels', function () {
    (new RolesAndPermissionsSeeder)->run();

    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertOk();
    $response->assertSee('stat-tile-info');
    $response->assertSee('stat-tile-success');
    $response->assertSee('stat-tile-warning');
    $response->assertSee('stat-tile-primary');
    $response->assertSee('stat-tile-danger');
    $response->assertSeeText('Products');
    $response->assertSeeText('Categories');
    $response->assertSeeText('Brands');
    $response->assertSeeText('Customers');
    $response->assertSeeText('Suppliers');
});
