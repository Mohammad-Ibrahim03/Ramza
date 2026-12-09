<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        $scores = [];
        foreach (array_keys(Review::CRITERIA) as $criterion) {
            $scores[$criterion] = fake()->numberBetween(3, 5);
        }

        return [...$scores, 'rating' => Review::overall($scores), 'comment' => fake()->sentence()];
    }

    public function forProject(Project $project): static
    {
        return $this->state([
            'project_id' => $project->id, 'reviewer_id' => $project->client_id,
            'reviewee_id' => $project->freelancer_id,
        ]);
    }

    public function matchingOverall(int $rating, int $variant): static
    {
        $values = [$rating, $rating, $rating, max(1, $rating - 1), min(5, $rating + 1)];
        $offset = $variant % count($values);
        $scores = array_combine(array_keys(Review::CRITERIA), [...array_slice($values, $offset), ...array_slice($values, 0, $offset)]);

        return $this->state([...$scores, 'rating' => $rating]);
    }
}
