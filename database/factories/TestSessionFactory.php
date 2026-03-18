<?php

namespace Database\Factories;

use App\Models\Test;
use App\Models\TestSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TestSession>
 */
class TestSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'test_id' => Test::factory(),
            'tester_token' => Str::random(64),
            'status' => 'started',
            'device_info' => [
                'user_agent' => fake()->userAgent(),
                'screen_width' => 1920,
                'screen_height' => 1080,
            ],
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'completed_at' => now(),
            'duration_ms' => 60000,
        ]);
    }
}
