<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\User;
use App\Role;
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
            'role' => Role::Member,
            'avatar' => 'piano',
            'current_streak' => 0,
            'longest_streak' => 0,
            'last_practiced_on' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Give the user a live paid plan, so they can play quizzes.
     */
    public function subscribed(string $planId = 'yearly'): static
    {
        return $this->afterCreating(function (User $user) use ($planId) {
            Subscription::forUser($user)->update([
                'access' => 'paid',
                'plan_id' => $planId,
                'status' => 'active',
                'provider' => Subscription::PROVIDER_STRIPE,
                'current_period_end' => $planId === 'lifetime' ? null : now()->addYear(),
            ]);
        });
    }

    /**
     * Indicate that the user is an admin.
     */
    /**
     * A member who hasn't finished the profile-setup step yet.
     */
    public function withoutProfileSetup(): static
    {
        return $this->state(fn (array $attributes) => [
            'avatar' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Admin,
        ]);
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
}
