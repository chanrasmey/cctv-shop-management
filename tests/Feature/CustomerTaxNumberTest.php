<?php

use App\Models\Customer;
use App\Models\User;

test('customer create and edit forms display tax number field', function () {
    $this->actingAs(User::factory()->admin()->create());

    $customer = Customer::create([
        'customer_code' => 'CUS-TAX-001',
        'name' => 'Tax Form Customer',
        'tax_number' => 'K001-901234567',
        'opening_balance' => 0,
        'status' => true,
    ]);

    $this->get(route('customers.create'))
        ->assertOk()
        ->assertSee('Tax Number')
        ->assertSee('name="tax_number"', false);

    $this->get(route('customers.edit', $customer))
        ->assertOk()
        ->assertSee('Tax Number')
        ->assertSee('K001-901234567');
});

test('customer can be created and updated with tax number', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('customers.store'), [
        'customer_code' => 'CUS-TAX-002',
        'name' => 'Acme Security Co.',
        'phone' => '012345678',
        'email' => 'billing@acme.test',
        'address' => 'Phnom Penh',
        'tax_number' => 'L001-123456789',
        'opening_balance' => 0,
        'status' => 1,
    ])->assertRedirect(route('customers.index'));

    $customer = Customer::where('customer_code', 'CUS-TAX-002')->firstOrFail();

    expect($customer->tax_number)->toBe('L001-123456789');

    $this->put(route('customers.update', $customer), [
        'customer_code' => 'CUS-TAX-002',
        'name' => 'Acme Security Co.',
        'phone' => '012345678',
        'email' => 'billing@acme.test',
        'address' => 'Phnom Penh',
        'tax_number' => 'L001-987654321',
        'opening_balance' => 0,
        'status' => 1,
    ])->assertRedirect(route('customers.index'));

    expect($customer->fresh()->tax_number)->toBe('L001-987654321');
});

test('customer tax number is optional and enforces max length of 100', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('customers.store'), [
        'customer_code' => 'CUS-TAX-003',
        'name' => 'Walk-in Taxless',
        'tax_number' => null,
        'opening_balance' => 0,
        'status' => 1,
    ])->assertRedirect(route('customers.index'));

    expect(Customer::where('customer_code', 'CUS-TAX-003')->firstOrFail()->tax_number)->toBeNull();

    $this->post(route('customers.store'), [
        'customer_code' => 'CUS-TAX-004',
        'name' => 'Invalid Tax Length',
        'tax_number' => str_repeat('X', 101),
        'opening_balance' => 0,
        'status' => 1,
    ])->assertSessionHasErrors('tax_number');
});
