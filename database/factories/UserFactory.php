<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function configure(): static
    {
        return $this
            ->afterMaking(function (User $user): void {
                $this->synchronizeNameFields($user);
            })
            ->afterCreating(function (User $user): void {
                $this->synchronizeNameFields($user);
                $user->saveQuietly();
            });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'name' => "{$firstName} {$lastName}",
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => Str::slug(fake()->unique()->userName(), separator: '-'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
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
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    private function synchronizeNameFields(User $user): void
    {
        $fullName = trim(implode(' ', array_filter([$user->first_name, $user->last_name])));

        if (filled($user->name) && $user->name !== $fullName) {
            $nameParts = preg_split('/\s+/', trim($user->name), 2, PREG_SPLIT_NO_EMPTY) ?: [];
            $user->first_name = $nameParts[0] ?? $user->first_name;
            $user->last_name = $nameParts[1] ?? $user->last_name;
        }

        if (blank($user->username) && filled($user->email)) {
            $user->username = Str::slug(Str::before($user->email, '@'), separator: '-');
        }
    }
}
