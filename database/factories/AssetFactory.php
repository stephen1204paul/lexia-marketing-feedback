<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::factory(),
            'name' => fake()->words(3, true),
            'type' => 'image',
            'file_path' => 'teams/1/test-asset.png',
            'status' => 'pending',
            'metadata' => [
                'original_name' => 'test-asset.png',
                'mime_type' => 'image/png',
                'size' => 1024,
            ],
        ];
    }

    public function withGoal(string $goalType = 'cta_click'): static
    {
        return $this->state(fn () => [
            'goal_type' => $goalType,
            'goal_regions' => [
                [
                    'x' => 0.7,
                    'y' => 0.8,
                    'width' => 0.25,
                    'height' => 0.15,
                    'label' => 'Buy Now Button',
                ],
            ],
        ]);
    }
}
