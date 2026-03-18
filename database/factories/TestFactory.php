<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Team;
use App\Models\Test;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Test>
 */
class TestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'team_id' => Team::factory(),
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'status' => 'active',
            'settings' => [
                'duration' => 60,
                'eye_tracking_required' => true,
                'survey_questions' => [],
            ],
            'target_testers' => 10,
            'share_token' => Str::random(64),
            'expires_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draft',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subDay(),
        ]);
    }

    public function mouseOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'settings' => [
                'duration' => 60,
                'eye_tracking_required' => false,
                'survey_questions' => [],
            ],
        ]);
    }
}
