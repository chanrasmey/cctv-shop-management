<?php

namespace App\Console\Commands;

use App\Models\CompanySetting;
use App\Models\User;
use Database\Seeders\CompanySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class InstallApplicationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:install
        {--admin-name=Administrator : Display name for the initial Admin user}
        {--admin-email= : Email for the initial Admin user}
        {--admin-password= : Password for the initial Admin user}
        {--create-default-admin : Create a default admin account when no users exist}
        {--only-if-empty : Only create the Admin user when the users table is empty}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initialize database, permissions, company settings, and optional initial Admin user for a fresh installation.';

    public function handle(): int
    {
        if (config('database.default') === 'sqlite') {
            $databasePath = (string) config('database.connections.sqlite.database');

            if ($databasePath !== '' && $databasePath !== ':memory:' && ! File::exists($databasePath)) {
                File::ensureDirectoryExists(dirname($databasePath));
                File::put($databasePath, '');
                $this->info("Created SQLite database at {$databasePath}");
            }
        }

        File::ensureDirectoryExists(storage_path('app/public'));

        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => CompanySeeder::class, '--force' => true]);

        CompanySetting::current();

        $adminEmail = trim((string) $this->option('admin-email'));
        $adminPassword = (string) $this->option('admin-password');
        $adminName = trim((string) $this->option('admin-name')) ?: 'Administrator';

        $onlyIfEmpty = (bool) $this->option('only-if-empty');
        $hasExistingUsers = User::query()->exists();

        if ($adminEmail !== '' && (! $onlyIfEmpty || ! $hasExistingUsers)) {
            $user = User::where('email', $adminEmail)->first();

            if (! $user) {
                $password = $adminPassword !== '' ? $adminPassword : 'Admin@1234';

                $user = User::create([
                    'name' => $adminName,
                    'email' => $adminEmail,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]);

                $this->info("Created Admin account: {$adminEmail}");
            } else {
                $user->update(['is_active' => true]);
                $this->info("Updated existing user as active Admin: {$adminEmail}");
            }

            $user->assignRole('Admin');
        } elseif ($this->option('create-default-admin') && User::query()->doesntExist()) {
            $user = User::create([
                'name' => $adminName,
                'email' => 'admin@cctvshop.local',
                'password' => Hash::make('Admin@1234'),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);

            $user->assignRole('Admin');
            $this->info('Created default Admin account: admin@cctvshop.local');
        }

        $this->info('CCTV Shop ERP installation initialized successfully.');

        return self::SUCCESS;
    }
}
