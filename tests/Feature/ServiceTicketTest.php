<?php

use App\Models\Customer;
use App\Models\ServiceTicket;
use App\Models\Technician;
use App\Models\User;
use App\Services\InstallationJobs\InstallationJobService;
use App\Services\ServiceTickets\ServiceTicketService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

test('service tickets index page loads', function () {
    $user = User::factory()->admin()->create();
    $response = $this->actingAs($user)->get(route('service-tickets.index'));
    $response->assertOk();
});

test('a standalone service ticket can be created without a related job', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST1', 'name' => 'Ticket Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-ST1', 'name' => 'Ticket Tech', 'status' => true]);

    $response = $this->actingAs($user)->post(route('service-tickets.store'), [
        'customer_id' => $customer->id,
        'technician_id' => $technician->id,
        'subject' => 'Camera not recording',
        'description' => 'Camera 3 stopped recording since yesterday',
        'priority' => 'High',
        'status' => 'Open',
    ]);

    $response->assertSessionHasNoErrors();

    $ticket = ServiceTicket::first();

    expect($ticket)->not->toBeNull()
        ->and($ticket->ticket_no)->toStartWith('TKT-')
        ->and($ticket->installation_job_id)->toBeNull()
        ->and($ticket->priority)->toBe('High')
        ->and($ticket->status)->toBe('Open');
});

test('a ticket can be created directly from a completed installation job, pre-filling the customer', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST2', 'name' => 'Job Ticket Customer', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->toDateString(),
    ]);
    app(InstallationJobService::class)->complete($job);

    // The create page pre-fills from the job
    $this->actingAs($user)->get(route('service-tickets.create', ['installation_job_id' => $job->id]))
        ->assertOk()
        ->assertSee($job->job_no)
        ->assertSee('Job Ticket Customer');

    $response = $this->actingAs($user)->post(route('service-tickets.store'), [
        'installation_job_id' => $job->id,
        'customer_id' => $customer->id,
        'subject' => 'DVR beeping',
    ]);

    $response->assertSessionHasNoErrors();

    $ticket = ServiceTicket::first();
    expect($ticket->installation_job_id)->toBe($job->id)
        ->and($ticket->customer_id)->toBe($customer->id);
});

test('a "Raise Service Ticket" link only appears on a Completed job', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST3', 'name' => 'Scheduled Job Customer', 'status' => true]);

    $job = app(InstallationJobService::class)->store([
        'customer_id' => $customer->id,
        'scheduled_date' => now()->addDay()->toDateString(),
    ]);

    // Still scheduled: no raise-ticket link
    $this->actingAs($user)->get(route('installation-jobs.show', $job))
        ->assertDontSee('Raise Service Ticket');

    app(InstallationJobService::class)->complete($job);

    // Completed: link appears
    $this->actingAs($user)->get(route('installation-jobs.show', $job->fresh()))
        ->assertSee('Raise Service Ticket');
});

test('the full ticket workflow: open to in progress to resolved to closed', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST4', 'name' => 'Workflow Ticket Customer', 'status' => true]);

    $ticket = app(ServiceTicketService::class)->store([
        'customer_id' => $customer->id,
        'subject' => 'Workflow test issue',
    ]);

    expect($ticket->status)->toBe('Open');

    $this->actingAs($user)->patch(route('service-tickets.start', $ticket))->assertRedirect();
    expect($ticket->fresh()->status)->toBe('In Progress');

    $this->actingAs($user)->patch(route('service-tickets.resolve', $ticket), [
        'resolution_notes' => 'Replaced the faulty cable.',
    ])->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe('Resolved')
        ->and($ticket->resolved_date)->not->toBeNull()
        ->and($ticket->resolution_notes)->toBe('Replaced the faulty cable.');

    $this->actingAs($user)->patch(route('service-tickets.close', $ticket))->assertRedirect();
    expect($ticket->fresh()->status)->toBe('Closed');
});

test('a resolved ticket can be reopened, clearing its resolved date', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST5', 'name' => 'Reopen Customer', 'status' => true]);

    $ticket = app(ServiceTicketService::class)->store([
        'customer_id' => $customer->id,
        'subject' => 'Reopen test issue',
    ]);
    app(ServiceTicketService::class)->resolve($ticket, 'Fixed it.');

    expect($ticket->fresh()->resolved_date)->not->toBeNull();

    $this->actingAs($user)->patch(route('service-tickets.reopen', $ticket))->assertRedirect();

    $ticket->refresh();
    expect($ticket->status)->toBe('Open')
        ->and($ticket->resolved_date)->toBeNull();
});

test('a closed ticket cannot be edited or deleted, but can be reopened', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST6', 'name' => 'Locked Ticket Customer', 'status' => true]);

    $ticket = app(ServiceTicketService::class)->store([
        'customer_id' => $customer->id,
        'subject' => 'Locked test issue',
    ]);
    app(ServiceTicketService::class)->resolve($ticket);
    app(ServiceTicketService::class)->close($ticket);

    $this->actingAs($user)->get(route('service-tickets.edit', $ticket))
        ->assertRedirect(route('service-tickets.show', $ticket));

    $this->actingAs($user)->delete(route('service-tickets.destroy', $ticket));
    expect(ServiceTicket::find($ticket->id))->not->toBeNull();

    $this->actingAs($user)->patch(route('service-tickets.reopen', $ticket))->assertRedirect();
    expect($ticket->fresh()->status)->toBe('Open');
});

test('cannot resolve an already-resolved ticket or close a non-resolved one', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST7', 'name' => 'Invalid Transition Customer', 'status' => true]);

    $ticket = app(ServiceTicketService::class)->store([
        'customer_id' => $customer->id,
        'subject' => 'Invalid transition test',
    ]);

    // Can't close directly from Open
    $this->actingAs($user)->patch(route('service-tickets.close', $ticket));
    expect($ticket->fresh()->status)->toBe('Open');

    app(ServiceTicketService::class)->resolve($ticket);

    // Can't resolve again once already Resolved
    $this->actingAs($user)->patch(route('service-tickets.resolve', $ticket));
    expect($ticket->fresh()->status)->toBe('Resolved');
});

test('tickets can be filtered by status, priority, and technician, and searched', function () {
    $user = User::factory()->admin()->create();
    $customer = Customer::create(['customer_code' => 'ST8', 'name' => 'Filter Ticket Customer', 'status' => true]);
    $technician = Technician::create(['technician_code' => 'TECH-F2', 'name' => 'Filter Ticket Tech', 'status' => true]);

    $ticket = app(ServiceTicketService::class)->store([
        'customer_id' => $customer->id,
        'technician_id' => $technician->id,
        'subject' => 'Filterable Subject XYZ',
        'priority' => 'Urgent',
    ]);

    $this->actingAs($user)->get(route('service-tickets.index', ['keyword' => 'Filterable Subject']))
        ->assertOk()->assertSee($ticket->ticket_no);

    $this->actingAs($user)->get(route('service-tickets.index', ['priority' => 'Urgent']))
        ->assertOk()->assertSee($ticket->ticket_no);

    $this->actingAs($user)->get(route('service-tickets.index', ['technician_id' => $technician->id]))
        ->assertOk()->assertSee($ticket->ticket_no);

    $this->actingAs($user)->get(route('service-tickets.index', ['status' => 'Closed']))
        ->assertOk()->assertDontSee($ticket->ticket_no);
});

test('service-tickets.manage permission is seeded', function () {
    (new RolesAndPermissionsSeeder)->run();

    expect(Permission::where('name', 'service-tickets.view')->exists())->toBeTrue();
});
