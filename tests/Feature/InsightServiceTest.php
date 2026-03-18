<?php

use App\Services\InsightService;

it('generates insights from heatmap grid data', function () {
    $service = app(InsightService::class);
    $gridSize = 50;
    $grid = array_fill(0, $gridSize * $gridSize, 0.0);

    // Create a hotspot in the top-left quadrant
    for ($y = 5; $y < 15; $y++) {
        for ($x = 5; $x < 15; $x++) {
            $grid[$y * $gridSize + $x] = 10.0;
        }
    }

    $insights = $service->generateInsights($grid, 'eye_gaze', $gridSize);

    expect($insights)->toBeArray();
    expect(count($insights))->toBeGreaterThanOrEqual(2);

    // Should have quadrant, hotspot, and concentration insights
    $titles = array_column($insights, 'title');
    expect($titles)->toContain('Strong attention bias');
});

it('returns no data insight for empty grid', function () {
    $service = app(InsightService::class);
    $grid = array_fill(0, 2500, 0.0);

    $insights = $service->generateInsights($grid, 'click');

    expect($insights)->toHaveCount(1);
    expect($insights[0]['title'])->toBe('No data');
});

it('detects balanced distribution', function () {
    $service = app(InsightService::class);
    $gridSize = 50;

    // Uniform distribution
    $grid = array_fill(0, $gridSize * $gridSize, 1.0);

    $insights = $service->generateInsights($grid, 'mouse_move', $gridSize);

    $titles = array_column($insights, 'title');
    expect($titles)->toContain('Balanced attention distribution');
});

it('detects concentrated attention', function () {
    $service = app(InsightService::class);
    $gridSize = 50;
    $grid = array_fill(0, $gridSize * $gridSize, 0.0);

    // Single extremely concentrated hotspot
    $grid[0] = 1000.0;

    $insights = $service->generateInsights($grid, 'fixation', $gridSize);

    $titles = array_column($insights, 'title');
    expect($titles)->toContain('Highly concentrated attention');
});

it('includes severity on all insights', function () {
    $service = app(InsightService::class);
    $gridSize = 50;
    $grid = array_fill(0, $gridSize * $gridSize, 1.0);
    $grid[0] = 100.0;

    $insights = $service->generateInsights($grid, 'eye_gaze', $gridSize);

    foreach ($insights as $insight) {
        expect($insight)->toHaveKeys(['title', 'description', 'severity']);
        expect(in_array($insight['severity'], ['info', 'low', 'medium', 'high']))->toBeTrue();
    }
});
