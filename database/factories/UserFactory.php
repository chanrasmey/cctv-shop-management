<?php

namespace Database\Factories;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('two-factor-secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-1', 'code-2']) ?: '[]'),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Assign the Admin role to the created user, seeding roles and permissions if needed.
     */
    public function admin(): static
    {
        return $this->afterCreating(function (User $user): void {
            if (! Role::where('name', 'Admin')->where('guard_name', 'web')->exists()) {
                (new RolesAndPermissionsSeeder)->run();
            }

            $user->assignRole('Admin');
        });
    }
}
