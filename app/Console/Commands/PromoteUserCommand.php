<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class PromoteUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:promote
        {email : The email address of the account to update}
        {--role=Admin : The role to assign (Admin, Manager, Cashier, or a custom role name)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign a role to a user by email. Use this to bootstrap the first Admin '
        .'account, or to fix an account that has no role and therefore cannot see the Users/Roles '
        .'pages in the UI (a chicken-and-egg problem the UI itself cannot solve).';

    public function handle(): int
    {
        $email = $this->argument('email');
        $roleName = $this->option('role');

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("No user found with email: {$email}");
            $this->line('Existing accounts:');

            User::pluck('email')->each(fn ($existingEmail) => $this->line(" - {$existingEmail}"));

            return self::FAILURE;
        }

        $role = Role::where('name', $roleName)->first();

        if (! $role) {
            $this->error("Role \"{$roleName}\" does not exist yet.");
            $this->line('Run the seeder first: php artisan db:seed --class="Database\Seeders\RolesAndPermissionsSeeder"');

            return self::FAILURE;
        }

        $user->assignRole($role);

        $this->info("Assigned the \"{$roleName}\" role to {$user->email}.");
        $this->line('They may need to log out and back in to see the change reflected in the sidebar.');

        return self::SUCCESS;
    }
}
