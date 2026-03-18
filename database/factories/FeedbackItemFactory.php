<?php

namespace Database\Factories;

use App\Models\Analysis;
use App\Models\FeedbackItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedbackItem>
 */
class FeedbackItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'analysis_id' => Analysis::factory(),
            'category' => fake()->randomElement(['technical', 'behavioral', 'psychology', 'cultural']),
            'severity' => fake()->randomElement(['critical', 'warning', 'suggestion']),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'recommendation' => fake()->paragraph(),
            'source' => 'ai',
            'score_impact' => fake()->numberBetween(1, 20),
            'order' => fake()->numberBetween(0, 10),
        ];
    }

    public function critical(): static
    {
        return $this->state(fn () => ['severity' => 'critical']);
    }

    public function warning(): static
    {
        return $this->state(fn () => ['severity' => 'warning']);
    }

    public function suggestion(): static
    {
        return $this->state(fn () => ['severity' => 'suggestion']);
    }

    public function technical(): static
    {
        return $this->state(fn () => ['category' => 'technical']);
    }

    public function behavioral(): static
    {
        return $this->state(fn () => ['category' => 'behavioral']);
    }

    public function psychology(): static
    {
        return $this->state(fn () => ['category' => 'psychology']);
    }

    public function cultural(): static
    {
        return $this->state(fn () => ['category' => 'cultural']);
    }
}
