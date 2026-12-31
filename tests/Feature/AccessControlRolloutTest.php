<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

test('cashier can access sales and sales returns but is forbidden from purchases, company settings, and reports', function () {
    (new RolesAndPermissionsSeeder)->run();

    $cashier = User::factory()->create();
    $cashier->assignRole('Cashier');

    $this->actingAs($cashier)->get(route('sales.index'))->assertOk();
    $this->actingAs($cashier)->get(route('sales.create'))->assertOk();
    $this->actingAs($cashier)->get(route('sales-returns.index'))->assertOk();
    $this->actingAs($cashier)->get(route('products.index'))->assertOk();
    $this->actingAs($cashier)->get(route('customers.index'))->assertOk();

    // Cashier lacks edit/delete on products and customers, and lacks purchases/settings/reports.
    $this->actingAs($cashier)->get(route('products.create'))->assertForbidden();
    $this->actingAs($cashier)->get(route('purchases.index'))->assertForbidden();
    $this->actingAs($cashier)->get(route('stock-adjustments.index'))->assertForbidden();
    $this->actingAs($cashier)->get(route('settings.company.edit'))->assertForbidden();
    $this->actingAs($cashier)->get(route('reports.sales'))->assertForbidden();
    $this->actingAs($cashier)->get(route('service-reports.index'))->assertForbidden();
});

test('manager can access business modules and reports but is forbidden from administration and company settings', function () {
    (new RolesAndPermissionsSeeder)->run();

    $manager = User::factory()->create();
    $manager->assignRole('Manager');

    $this->actingAs($manager)->get(route('purchases.index'))->assertOk();
    $this->actingAs($manager)->get(route('stock-adjustments.index'))->assertOk();
    $this->actingAs($manager)->get(route('reports.sales'))->assertOk();
    $this->actingAs($manager)->get(route('service-reports.index'))->assertOk();

    $this->actingAs($manager)->get(route('users.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('roles.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('settings.company.edit'))->assertForbidden();
    $this->actingAs($manager)->get(route('settings.backups.index'))->assertForbidden();
});

test('roleless user is forbidden from permission-gated modules', function () {
    (new RolesAndPermissionsSeeder)->run();

    $roleless = User::factory()->create();

    $this->actingAs($roleless)->get(route('dashboard'))->assertOk();
    $this->actingAs($roleless)->get(route('categories.index'))->assertForbidden();
    $this->actingAs($roleless)->get(route('sales.index'))->assertForbidden();
    $this->actingAs($roleless)->get(route('settings.company.edit'))->assertForbidden();
});
