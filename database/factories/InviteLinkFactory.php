<?php

namespace Database\Factories;

use App\Models\InviteLink;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InviteLink>
 */
class InviteLinkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'code' => Str::lower(Str::random(10)),
            'months' => fake()->numberBetween(1, 12),
            'is_active' => true,
        ];
    }

    /**
     * An invite link an admin has switched off.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
