<?php

use App\Models\Service;
use App\Models\Technician;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

test('an authenticated user can view the service catalog', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->get(route('services.index'));

    $response->assertOk();
});

test('a service can be created with valid data', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->post(route('services.store'), [
        'service_code' => 'SVC-001',
        'name' => 'CCTV Installation - 4 Camera Package',
        'description' => 'Standard 4-camera install with cabling.',
        'category' => 'Installation',
        'price' => 250.50,
        'duration_minutes' => 180,
        'status' => '1',
    ]);

    $response->assertRedirect(route('services.index'));

    $service = Service::where('service_code', 'SVC-001')->first();

    expect($service)->not->toBeNull()
        ->and((float) $service->price)->toBe(250.5)
        ->and($service->duration_minutes)->toBe(180)
        ->and($service->status)->toBeTrue();
});

test('service_code must be unique', function () {
    $user = User::factory()->admin()->create();

    Service::create([
        'service_code' => 'SVC-001',
        'name' => 'Existing Service',
        'price' => 100,
        'status' => true,
    ]);

    $response = $this->actingAs($user)->post(route('services.store'), [
        'service_code' => 'SVC-001',
        'name' => 'Duplicate Code',
        'price' => 50,
        'status' => '1',
    ]);

    $response->assertSessionHasErrors('service_code');
});

test('price is required and must be numeric', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->post(route('services.store'), [
        'service_code' => 'SVC-002',
        'name' => 'Bad Price Service',
        'price' => 'not-a-number',
        'status' => '1',
    ]);

    $response->assertSessionHasErrors('price');
});

test('a service can be updated', function () {
    $user = User::factory()->admin()->create();

    $service = Service::create([
        'service_code' => 'SVC-003',
        'name' => 'Original Name',
        'price' => 100,
        'status' => true,
    ]);

    $response = $this->actingAs($user)->put(route('services.update', $service), [
        'service_code' => 'SVC-003',
        'name' => 'Updated Name',
        'price' => 150,
        'status' => '0',
    ]);

    $response->assertRedirect(route('services.index'));

    $service->refresh();

    expect($service->name)->toBe('Updated Name')
        ->and((float) $service->price)->toBe(150.0)
        ->and($service->status)->toBeFalse();
});

test('a service can be deleted', function () {
    $user = User::factory()->admin()->create();

    $service = Service::create([
        'service_code' => 'SVC-004',
        'name' => 'To Delete',
        'price' => 100,
        'status' => true,
    ]);

    $response = $this->actingAs($user)->delete(route('services.destroy', $service));

    $response->assertRedirect(route('services.index'));
    expect(Service::find($service->id))->toBeNull();
});

test('the service catalog can be searched', function () {
    $user = User::factory()->admin()->create();

    Service::create(['service_code' => 'SVC-100', 'name' => 'Camera Installation', 'price' => 100, 'status' => true]);
    Service::create(['service_code' => 'SVC-200', 'name' => 'Network Setup', 'price' => 200, 'status' => true]);

    $response = $this->actingAs($user)->get(route('services.index', ['search' => 'Camera']));

    $response->assertOk();
    $response->assertSee('Camera Installation');
    $response->assertDontSee('Network Setup');
});

// --- Technicians ---

test('an authenticated user can view the technicians list', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->get(route('technicians.index'));

    $response->assertOk();
});

test('a technician can be created without a linked user account', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->post(route('technicians.store'), [
        'technician_code' => 'TECH-001',
        'name' => 'Sok Dara',
        'phone' => '012345678',
        'specialization' => 'CCTV',
        'status' => '1',
    ]);

    $response->assertRedirect(route('technicians.index'));

    $technician = Technician::where('technician_code', 'TECH-001')->first();

    expect($technician)->not->toBeNull()
        ->and($technician->user_id)->toBeNull();
});

test('a technician can be linked to an existing user account', function () {
    $actor = User::factory()->admin()->create();
    $linkedUser = User::factory()->create();

    $response = $this->actingAs($actor)->post(route('technicians.store'), [
        'technician_code' => 'TECH-002',
        'name' => 'Linked Tech',
        'user_id' => $linkedUser->id,
        'status' => '1',
    ]);

    $response->assertRedirect(route('technicians.index'));

    $technician = Technician::where('technician_code', 'TECH-002')->first();

    expect($technician->user_id)->toBe($linkedUser->id)
        ->and($technician->user->email)->toBe($linkedUser->email);
});

test('technician_code must be unique', function () {
    $user = User::factory()->admin()->create();

    Technician::create(['technician_code' => 'TECH-003', 'name' => 'Existing', 'status' => true]);

    $response = $this->actingAs($user)->post(route('technicians.store'), [
        'technician_code' => 'TECH-003',
        'name' => 'Duplicate',
        'status' => '1',
    ]);

    $response->assertSessionHasErrors('technician_code');
});

test('deleting a linked user does not delete the technician record, just unlinks it', function () {
    $actor = User::factory()->admin()->create();
    $linkedUser = User::factory()->create();

    $technician = Technician::create([
        'technician_code' => 'TECH-004',
        'name' => 'Field Tech',
        'user_id' => $linkedUser->id,
        'status' => true,
    ]);

    $linkedUser->delete();
    $technician->refresh();

    expect($technician)->not->toBeNull()
        ->and($technician->user_id)->toBeNull();
});

test('a technician can be updated', function () {
    $user = User::factory()->admin()->create();

    $technician = Technician::create([
        'technician_code' => 'TECH-005',
        'name' => 'Old Name',
        'status' => true,
    ]);

    $response = $this->actingAs($user)->put(route('technicians.update', $technician), [
        'technician_code' => 'TECH-005',
        'name' => 'New Name',
        'specialization' => 'Access Control',
        'status' => '0',
    ]);

    $response->assertRedirect(route('technicians.index'));

    $technician->refresh();

    expect($technician->name)->toBe('New Name')
        ->and($technician->specialization)->toBe('Access Control')
        ->and($technician->status)->toBeFalse();
});

test('a technician can be deleted', function () {
    $user = User::factory()->admin()->create();

    $technician = Technician::create(['technician_code' => 'TECH-006', 'name' => 'To Delete', 'status' => true]);

    $response = $this->actingAs($user)->delete(route('technicians.destroy', $technician));

    $response->assertRedirect(route('technicians.index'));
    expect(Technician::find($technician->id))->toBeNull();
});

test('services.manage and technicians.manage permissions exist after seeding', function () {
    (new RolesAndPermissionsSeeder)->run();

    expect(Permission::where('name', 'services.view')->exists())->toBeTrue()
        ->and(Permission::where('name', 'technicians.view')->exists())->toBeTrue();
});

test('service create and edit views render without error', function () {
    $user = User::factory()->admin()->create();

    $service = Service::create(['service_code' => 'SVC-500', 'name' => 'Render Test', 'price' => 100, 'status' => true]);

    $this->actingAs($user)->get(route('services.create'))->assertOk();
    $this->actingAs($user)->get(route('services.edit', $service))->assertOk();
});

test('technician create and edit views render without error', function () {
    $user = User::factory()->admin()->create();

    $technician = Technician::create(['technician_code' => 'TECH-500', 'name' => 'Render Test', 'status' => true]);

    $this->actingAs($user)->get(route('technicians.create'))->assertOk();
    $this->actingAs($user)->get(route('technicians.edit', $technician))->assertOk();
});
