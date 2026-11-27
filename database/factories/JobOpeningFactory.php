<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class JobOpeningFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => User::factory(), 'title' => fake()->jobTitle(),
            'description' => fake()->paragraph(), 'created_at' => now(),
        ];
    }
}
