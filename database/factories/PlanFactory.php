<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('plan-??????'),
            'name' => fake()->unique()->words(2, true),
            'audience' => 'freelancer',
            'price_cents' => 1500,
            'boost_weight' => 2,
            'gives_badge' => true,
            'features' => [],
        ];
    }
}
