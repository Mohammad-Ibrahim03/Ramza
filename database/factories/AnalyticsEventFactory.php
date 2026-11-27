<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AnalyticsEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null, 'session_id' => (string) Str::uuid(),
            'event' => 'page_view', 'path' => '/talent', 'duration_ms' => null,
            'props' => ['source' => 'organic'], 'created_at' => now(),
        ];
    }

    public function pageLeave(int $duration): static
    {
        return $this->state(['event' => 'page_leave', 'duration_ms' => $duration]);
    }
}
