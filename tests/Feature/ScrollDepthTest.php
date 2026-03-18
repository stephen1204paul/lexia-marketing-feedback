<?php

use App\Models\Asset;
use App\Models\HeatmapData;
use App\Models\Test;
use App\Models\User;
use App\Services\InsightService;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
});

describe('scroll depth insights', function () {
    it('generates scroll-specific depth insight', function () {
        $service = app(InsightService::class);
        $gridSize = 50;

        // Create a grid where top rows have high intensity, bottom rows have low
        $grid = [];
        for ($row = 0; $row < $gridSize; $row++) {
            for ($col = 0; $col < $gridSize; $col++) {
                // Intensity decreases as you go down
                $grid[] = max(0, 100.0 - ($row * 3.0));
            }
        }

        $insights = $service->generateInsights($grid, 'scroll', $gridSize);

        // Should include a scroll depth insight
        $scrollInsight = collect($insights)->first(fn ($i) => str_contains($i['title'], 'scroll depth'));
        expect($scrollInsight)->not->toBeNull()
            ->and($scrollInsight['title'])->toContain('Average scroll depth');
    });

    it('does not add scroll insight for non-scroll types', function () {
        $service = app(InsightService::class);
        $grid = array_fill(0, 2500, 5.0);

        $insights = $service->generateInsights($grid, 'click');

        $scrollInsight = collect($insights)->first(fn ($i) => str_contains($i['title'], 'scroll depth'));
        expect($scrollInsight)->toBeNull();
    });
});

describe('scroll heatmap data on test show', function () {
    it('passes scroll heatmap data to test show page', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $test = Test::factory()->create([
            'asset_id' => $asset->id,
            'team_id' => $this->team->id,
        ]);

        HeatmapData::create([
            'test_id' => $test->id,
            'type' => 'scroll',
            'data_points' => array_fill(0, 2500, 1.0),
            'session_count' => 3,
            'generated_at' => now(),
            'metadata' => ['grid_size' => 50],
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.show', $test))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Show')
                ->has('heatmaps.scroll')
            );
    });
});
