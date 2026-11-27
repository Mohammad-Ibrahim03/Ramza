<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

class FreelancerProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->freelancer(),
            'kind' => 'graduate',
            'headline' => fake()->jobTitle(),
            'bio' => fake()->paragraph(),
            'city' => 'Amman',
            'skills' => ['design', 'branding'],
            'is_verified' => true,
            'verified_at' => now(),
        ];
    }
}
