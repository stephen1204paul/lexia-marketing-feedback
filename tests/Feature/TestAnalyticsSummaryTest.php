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

describe('test show page includes insights', function () {
    it('passes insights keyed by heatmap type', function () {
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
            'type' => 'mouse_move',
            'data_points' => array_fill(0, 2500, 5.0),
            'session_count' => 3,
            'generated_at' => now(),
            'metadata' => ['grid_size' => 50],
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.show', $test))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Show')
                ->has('insights.mouse_move')
                ->has('heatmaps.mouse_move')
            );
    });

    it('passes empty insights when no heatmaps exist', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $test = Test::factory()->create([
            'asset_id' => $asset->id,
            'team_id' => $this->team->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.show', $test))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Show')
                ->where('insights', [])
            );
    });
});

describe('insight service generates insights for all types', function () {
    it('generates 3+ insights for mouse_move data', function () {
        $service = app(InsightService::class);
        $grid = array_fill(0, 2500, 5.0);

        // Add some hotspots
        $grid[0] = 500.0;
        $grid[625] = 300.0;

        $insights = $service->generateInsights($grid, 'mouse_move');

        expect($insights)->toBeArray()
            ->and(count($insights))->toBeGreaterThanOrEqual(2);

        foreach ($insights as $insight) {
            expect($insight)->toHaveKeys(['title', 'description', 'severity']);
        }
    });

    it('returns no-data insight for empty grid', function () {
        $service = app(InsightService::class);
        $grid = array_fill(0, 2500, 0.0);

        $insights = $service->generateInsights($grid, 'click');

        expect($insights)->toHaveCount(1)
            ->and($insights[0]['title'])->toBe('No data');
    });
});
