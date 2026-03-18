<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Analysis>
 */
class AnalysisFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'type' => 'ai_prediction',
            'model' => 'anthropic/claude-sonnet-4-20250514',
            'status' => 'complete',
            'overall_score' => fake()->numberBetween(30, 95),
            'results' => [
                'overall_score' => fake()->numberBetween(30, 95),
                'summary' => fake()->sentence(),
                'items' => [],
            ],
            'processing_time_ms' => fake()->numberBetween(5000, 30000),
        ];
    }

    public function queued(): static
    {
        return $this->state(fn () => [
            'status' => 'queued',
            'overall_score' => null,
            'results' => null,
            'processing_time_ms' => null,
        ]);
    }

    public function processing(): static
    {
        return $this->state(fn () => [
            'status' => 'processing',
            'overall_score' => null,
            'results' => null,
            'processing_time_ms' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => 'failed',
            'overall_score' => null,
            'results' => ['error' => 'Analysis failed'],
            'processing_time_ms' => fake()->numberBetween(1000, 5000),
        ]);
    }
}
