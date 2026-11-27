<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'applicant_name' => fake()->name(), 'applicant_email' => fake()->unique()->safeEmail(),
            'kind' => 'student', 'cv_url' => 'demo-history/cvs/applicant.pdf',
            'portfolio_url' => 'https://portfolio.example.test/',
            'documents' => [], 'status' => 'pending', 'submitted_at' => now(), 'due_at' => now()->addDays(2),
        ];
    }

    public function graduate(string $document): static
    {
        return $this->state([
            'kind' => 'graduate', 'cv_url' => null, 'portfolio_url' => null,
            'documents' => [['type' => 'degree', 'file_url' => $document]],
        ]);
    }
}
