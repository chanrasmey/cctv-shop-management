<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ActivateUserCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:activate {email : The email address of the account to reactivate}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reactivate a deactivated user account by email. Use this if an account was '
        .'locked out via User Management (is_active = false) and needs to log in again.';

    public function handle(): int
    {
        $email = $this->argument('email');

        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("No user found with email: {$email}");
            $this->line('Existing accounts:');

            User::pluck('email')->each(fn ($existingEmail) => $this->line(" - {$existingEmail}"));

            return self::FAILURE;
        }

        if ($user->is_active) {
            $this->info("{$user->email} is already active.");

            return self::SUCCESS;
        }

        $user->update(['is_active' => true]);

        $this->info("Reactivated {$user->email}. They can log in again immediately.");

        return self::SUCCESS;
    }
}
