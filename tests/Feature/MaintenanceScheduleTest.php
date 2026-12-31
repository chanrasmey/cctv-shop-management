<?php

use App\Models\Customer;
use App\Models\MaintenanceSchedule;
use App\Models\Technician;
use App\Models\User;
use App\Services\InstallationJobs\InstallationJobService;
use App\Services\Maintenance\MaintenanceScheduleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

test('maintenance schedules index page loads', function () {
    $user = User::factory()->admin()->create();
    $response = $this->actingAs($user)->get(route('maintenance-schedules.index'));
    $response->assertOk();
});

test('a standalone maintenance schedule can be created without a related job', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS1', 'name' => 'Maintenance Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-MS1', 'name' => 'Maintenance Tech', 'status' => true]);

    $response = $this->actingAs($user)->post(route('maintenance-schedules.store'), [
        'customer_id' => $customer->id,
        'technician_id' => $technician->id,
        'frequency' => 'Quarterly',
        'start_date' => now()->toDateString(),
        'next_due_date' => now()->addMonths(3)->toDateString(),
        'status' => 'Active',
    ]);

    $response->assertSessionHasNoErrors();

    $schedule = MaintenanceSchedule::first();

    expect($schedule)->not->toBeNull()
        ->and($schedule->schedule_no)->toStartWith('MNT-')
        ->and($schedule->installation_job_id)->toBeNull()
        ->and($schedule->frequency)->toBe('Quarterly')
        ->and($schedule->status)->toBe('Active');
});

test('a schedule can be created directly from a completed installation job, pre-filling the customer', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS2', 'name' => 'Job Maintenance Customer', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->toDateString(),
    ]);
    app(InstallationJobService::class)->complete($job);

    $this->actingAs($user)->get(route('maintenance-schedules.create', ['installation_job_id' => $job->id]))
        ->assertOk()
        ->assertSee($job->job_no)
        ->assertSee('Job Maintenance Customer');

    $response = $this->actingAs($user)->post(route('maintenance-schedules.store'), [
        'installation_job_id' => $job->id,
        'customer_id' => $customer->id,
        'frequency' => 'Monthly',
        'next_due_date' => now()->addMonth()->toDateString(),
    ]);

    $response->assertSessionHasNoErrors();

    $schedule = MaintenanceSchedule::first();
    expect($schedule->installation_job_id)->toBe($job->id)
        ->and($schedule->customer_id)->toBe($customer->id);
});

test('a "Schedule Maintenance" link only appears on a Completed job', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS3', 'name' => 'Scheduled Job Customer 2', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    $this->actingAs($user)->get(route('installation-jobs.show', $job))
        ->assertDontSee('Schedule Maintenance');

    app(InstallationJobService::class)->complete($job);

    $this->actingAs($user)->get(route('installation-jobs.show', $job->fresh()))
        ->assertSee('Schedule Maintenance');
});

test('logging a visit records history and correctly advances next_due_date by the frequency', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS4', 'name' => 'Visit Customer', 'status' => true]);

    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Quarterly',
        'start_date' => '2026-01-01',
        'next_due_date' => '2026-04-01',
    ]);

    $response = $this->actingAs($user)->patch(route('maintenance-schedules.log-visit', $schedule), [
        'visit_date' => '2026-04-01',
        'notes' => 'Cleaned all cameras, checked DVR storage.',
    ]);

    $response->assertRedirect();

    $schedule->refresh();

    expect($schedule->last_visit_date->toDateString())->toBe('2026-04-01')
        ->and($schedule->next_due_date->toDateString())->toBe('2026-07-01')
        ->and($schedule->visits)->toHaveCount(1)
        ->and($schedule->visits->first()->notes)->toBe('Cleaned all cameras, checked DVR storage.');
});

test('logging multiple visits accumulates history and keeps advancing the due date', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS5', 'name' => 'Multi Visit Customer', 'status' => true]);

    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Monthly',
        'start_date' => '2026-01-01',
        'next_due_date' => '2026-02-01',
    ]);

    $this->actingAs($user)->patch(route('maintenance-schedules.log-visit', $schedule), ['visit_date' => '2026-02-01']);
    $this->actingAs($user)->patch(route('maintenance-schedules.log-visit', $schedule), ['visit_date' => '2026-03-01']);

    $schedule->refresh();

    expect($schedule->visits)->toHaveCount(2)
        ->and($schedule->next_due_date->toDateString())->toBe('2026-04-01');
});

test('a visit cannot be logged on a paused schedule', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS6', 'name' => 'Paused Customer', 'status' => true]);

    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Quarterly',
        'next_due_date' => now()->addMonths(3)->toDateString(),
    ]);
    app(MaintenanceScheduleService::class)->pause($schedule);

    $this->actingAs($user)->patch(route('maintenance-schedules.log-visit', $schedule));

    expect($schedule->fresh()->visits)->toHaveCount(0);
});

test('a schedule can be paused and resumed', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS7', 'name' => 'Pause Resume Customer', 'status' => true]);

    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Quarterly',
        'next_due_date' => now()->addMonths(3)->toDateString(),
    ]);

    $this->actingAs($user)->patch(route('maintenance-schedules.pause', $schedule))->assertRedirect();
    expect($schedule->fresh()->status)->toBe('Paused');

    $this->actingAs($user)->patch(route('maintenance-schedules.resume', $schedule))->assertRedirect();
    expect($schedule->fresh()->status)->toBe('Active');
});

test('a cancelled schedule cannot be edited, and a schedule with logged visits cannot be deleted', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS8', 'name' => 'Cancel Customer', 'status' => true]);

    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Quarterly',
        'next_due_date' => now()->addMonths(3)->toDateString(),
    ]);
    app(MaintenanceScheduleService::class)->logVisit($schedule, ['visit_date' => now()->toDateString()]);

    $this->actingAs($user)->delete(route('maintenance-schedules.destroy', $schedule));
    expect(MaintenanceSchedule::find($schedule->id))->not->toBeNull();

    app(MaintenanceScheduleService::class)->cancel($schedule);

    $this->actingAs($user)->get(route('maintenance-schedules.edit', $schedule))
        ->assertRedirect(route('maintenance-schedules.show', $schedule));
});

test('the due-only filter and overdue detection work correctly', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS9', 'name' => 'Due Customer', 'status' => true]);

    $overdueSchedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Quarterly',
        'next_due_date' => now()->subDay()->toDateString(),
    ]);

    $futureSchedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'frequency' => 'Quarterly',
        'next_due_date' => now()->addMonths(2)->toDateString(),
    ]);

    expect($overdueSchedule->isOverdue())->toBeTrue()
        ->and($futureSchedule->isOverdue())->toBeFalse();

    $this->actingAs($user)->get(route('maintenance-schedules.index', ['due_only' => 1]))
        ->assertOk()
        ->assertSee($overdueSchedule->schedule_no)
        ->assertDontSee($futureSchedule->schedule_no);
});

test('schedules can be searched and filtered by status and technician', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'MS10', 'name' => 'Filter Maintenance Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-MS10', 'name' => 'Filter Maintenance Tech', 'status' => true]);

    $schedule = app(MaintenanceScheduleService::class)->store([
        'customer_id' => $customer->id,
        'technician_id' => $technician->id,
        'frequency' => 'Quarterly',
        'next_due_date' => now()->addMonths(3)->toDateString(),
    ]);

    $this->actingAs($user)->get(route('maintenance-schedules.index', ['keyword' => $schedule->schedule_no]))
        ->assertOk()->assertSee($schedule->schedule_no);

    $this->actingAs($user)->get(route('maintenance-schedules.index', ['technician_id' => $technician->id]))
        ->assertOk()->assertSee($schedule->schedule_no);

    $this->actingAs($user)->get(route('maintenance-schedules.index', ['status' => 'Cancelled']))
        ->assertOk()->assertDontSee($schedule->schedule_no);
});

test('maintenance-schedules.manage permission is seeded', function () {
    (new RolesAndPermissionsSeeder)->run();

    expect(Permission::where('name', 'maintenance-schedules.view')->exists())->toBeTrue();
});
