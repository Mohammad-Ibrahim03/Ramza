<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'category' => fake()->randomElement(['design', 'architecture', 'video', 'writing']),
            'min_price_cents' => 10000,
            'pricing_rules' => ['concepts' => 2500, 'revisions' => 1500],
            'is_active' => true,
        ];
    }
}
