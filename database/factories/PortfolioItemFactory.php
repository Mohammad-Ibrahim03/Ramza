<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\FreelancerProfile;

class PortfolioItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'freelancer_id' => fn () => FreelancerProfile::factory()->create()->user_id,
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'media_kind' => 'link',
            'media_url' => 'https://example.com/',
            'is_public' => true,
        ];
    }
}
