<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'client',
            'country' => 'US',
            'is_active' => true,
        ];
    }

    protected static ?string $password = null;

    public function admin(): static
    {
        return $this->state(['role' => 'admin', 'country' => 'JO']);
    }

    public function freelancer(): static
    {
        return $this->state(['role' => 'freelancer', 'country' => 'JO']);
    }
}
