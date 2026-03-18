<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\GeneratedImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GeneratedImage>
 */
class GeneratedImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'analysis_id' => Analysis::factory(),
            'user_id' => User::factory(),
            'mode' => 'full_redesign',
            'status' => 'queued',
            'prompt' => fake()->paragraph(),
            'model' => 'openrouter/google/gemini-2.0-flash-exp:free',
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'complete',
            'file_path' => 'generated/test-generated.png',
            'thumbnail_path' => 'generated/thumbs/test-generated.png',
            'processing_time_ms' => fake()->numberBetween(10000, 60000),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => 'failed',
            'metadata' => ['error' => 'Image generation failed'],
            'processing_time_ms' => fake()->numberBetween(5000, 15000),
        ]);
    }

    public function promoted(): static
    {
        return $this->completed()->state(fn () => [
            'promoted_asset_id' => Asset::factory(),
        ]);
    }
}
