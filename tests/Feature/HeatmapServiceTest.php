<?php

use App\Models\Asset;
use App\Models\EyeFixation;
use App\Models\EyeTrackingEvent;
use App\Models\HeatmapData;
use App\Models\MouseEvent;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;
use App\Services\HeatmapService;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;

    $this->asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $this->test = Test::factory()->create([
        'asset_id' => $this->asset->id,
        'team_id' => $this->team->id,
        'status' => 'active',
    ]);

    $this->service = app(HeatmapService::class);
});

it('generates mouse_move heatmap from MouseEvent data', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 2000,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.1,
        'y' => 0.1,
        'timestamp_ms' => 3000,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'mouse_move');

    expect($heatmap)->toBeInstanceOf(HeatmapData::class);
    expect($heatmap->type)->toBe('mouse_move');
    expect($heatmap->test_id)->toBe($this->test->id);
    expect($heatmap->session_count)->toBe(1);
    expect($heatmap->data_points)->toHaveCount(2500);

    // Cell at (25, 25) should have count 2 (two events at 0.5, 0.5)
    $idx = 25 * 50 + 25;
    expect($heatmap->data_points[$idx])->toEqual(2);

    // Cell at (5, 5) should have count 1 (one event at 0.1, 0.1)
    $idx2 = 5 * 50 + 5;
    expect($heatmap->data_points[$idx2])->toEqual(1);

    expect($heatmap->metadata['total_events'])->toBe(3);
    expect($heatmap->metadata['max_intensity'])->toEqual(2);
    expect($heatmap->metadata['grid_size'])->toBe(50);
});

it('generates click heatmap from click events', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'click',
        'x' => 0.3,
        'y' => 0.7,
        'timestamp_ms' => 1000,
    ]);

    // This move event should NOT appear in click heatmap
    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.9,
        'y' => 0.9,
        'timestamp_ms' => 2000,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'click');

    expect($heatmap->type)->toBe('click');
    expect($heatmap->data_points)->toHaveCount(2500);
    expect($heatmap->metadata['total_events'])->toBe(1);

    // Cell at (15, 35) for coordinates (0.3, 0.7)
    $idx = 35 * 50 + 15;
    expect($heatmap->data_points[$idx])->toEqual(1);

    // Cell for the move event should be 0
    $moveIdx = 45 * 50 + 45;
    expect($heatmap->data_points[$moveIdx])->toEqual(0);
});

it('generates scroll heatmap from scroll events', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'scroll',
        'x' => 0.0,
        'y' => 0.0,
        'timestamp_ms' => 1000,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'scroll',
        'x' => 0.99,
        'y' => 0.99,
        'timestamp_ms' => 2000,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'scroll');

    expect($heatmap->type)->toBe('scroll');
    expect($heatmap->data_points)->toHaveCount(2500);
    expect($heatmap->metadata['total_events'])->toBe(2);

    // Corner cells should each have count 1
    // (0,0) -> grid (0,0) -> index 0
    expect($heatmap->data_points[0])->toEqual(1);

    // (0.99, 0.99) -> grid (49,49) -> index 49*50+49 = 2499
    expect($heatmap->data_points[2499])->toEqual(1);
});

it('generates eye_gaze heatmap from EyeTrackingEvent data', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    EyeTrackingEvent::create([
        'session_id' => $session->id,
        'x' => 0.2,
        'y' => 0.4,
        'timestamp_ms' => 1000,
    ]);

    EyeTrackingEvent::create([
        'session_id' => $session->id,
        'x' => 0.2,
        'y' => 0.4,
        'timestamp_ms' => 1033,
    ]);

    EyeTrackingEvent::create([
        'session_id' => $session->id,
        'x' => 0.8,
        'y' => 0.6,
        'timestamp_ms' => 2000,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'eye_gaze');

    expect($heatmap->type)->toBe('eye_gaze');
    expect($heatmap->data_points)->toHaveCount(2500);
    expect($heatmap->metadata['total_events'])->toBe(3);
    expect($heatmap->session_count)->toBe(1);

    // (0.2, 0.4) -> grid (10, 20) -> index 20*50+10 = 1010
    expect($heatmap->data_points[1010])->toEqual(2);

    // (0.8, 0.6) -> grid (40, 30) -> index 30*50+40 = 1540
    expect($heatmap->data_points[1540])->toEqual(1);
});

it('generates fixation heatmap weighted by duration with ordinal grids', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    // Create fixations directly (skip GazeAnalysisService computation)
    EyeFixation::create([
        'session_id' => $session->id,
        'seq_index' => 1,
        'x' => 0.5,
        'y' => 0.5,
        'start_ms' => 0,
        'end_ms' => 500,
        'duration_ms' => 500,
        'dispersion' => 0.02,
    ]);

    EyeFixation::create([
        'session_id' => $session->id,
        'seq_index' => 2,
        'x' => 0.1,
        'y' => 0.1,
        'start_ms' => 600,
        'end_ms' => 800,
        'duration_ms' => 200,
        'dispersion' => 0.03,
    ]);

    EyeFixation::create([
        'session_id' => $session->id,
        'seq_index' => 3,
        'x' => 0.5,
        'y' => 0.5,
        'start_ms' => 900,
        'end_ms' => 1000,
        'duration_ms' => 100,
        'dispersion' => 0.01,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'fixation');

    expect($heatmap->type)->toBe('fixation');
    expect($heatmap->data_points)->toHaveCount(2500);
    expect($heatmap->metadata['total_events'])->toBe(3);

    // Fixation weight = max(1.0, duration_ms / 100.0)
    // 500ms -> weight 5.0, 200ms -> weight 2.0, 100ms -> weight 1.0
    $centerIdx = 25 * 50 + 25; // (0.5, 0.5)
    $cornerIdx = 5 * 50 + 5;   // (0.1, 0.1)

    // Center has two fixations: 5.0 + 1.0 = 6.0
    expect($heatmap->data_points[$centerIdx])->toEqual(6);
    // Corner has one fixation: 2.0
    expect($heatmap->data_points[$cornerIdx])->toEqual(2);

    // Max intensity should be the center cell
    expect($heatmap->metadata['max_intensity'])->toEqual(6);

    // Ordinal grids should exist
    expect($heatmap->metadata)->toHaveKey('ordinal_grids');
    $ordinalGrids = $heatmap->metadata['ordinal_grids'];

    // 5 ordinal grids (keys 1-5)
    expect($ordinalGrids)->toHaveCount(5);

    // Ordinal grid 1 should have weight at center (seq_index=1)
    expect($ordinalGrids[1][$centerIdx])->toEqual(5);
    expect($ordinalGrids[1][$cornerIdx])->toEqual(0);

    // Ordinal grid 2 should have weight at corner (seq_index=2)
    expect($ordinalGrids[2][$cornerIdx])->toEqual(2);
    expect($ordinalGrids[2][$centerIdx])->toEqual(0);

    // Ordinal grid 3 should have weight at center (seq_index=3)
    expect($ordinalGrids[3][$centerIdx])->toEqual(1);
});

it('returns empty grid when test has no completed sessions', function () {
    // Create a session that is NOT completed
    TestSession::factory()->create([
        'test_id' => $this->test->id,
        'status' => 'started',
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'mouse_move');

    expect($heatmap)->toBeInstanceOf(HeatmapData::class);
    expect($heatmap->data_points)->toHaveCount(2500);
    expect($heatmap->session_count)->toBe(0);
    expect($heatmap->metadata['total_events'])->toBe(0);
    expect($heatmap->metadata['max_intensity'])->toEqual(0);

    // All cells should be zero
    $nonZero = array_filter($heatmap->data_points, fn ($v) => $v > 0);
    expect($nonZero)->toBeEmpty();
});

it('updates existing heatmap data via upsert', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    // Generate first time
    $heatmap1 = $this->service->generateForTest($this->test, 'mouse_move');
    $firstId = $heatmap1->id;
    $centerIdx = 25 * 50 + 25;
    expect($heatmap1->data_points[$centerIdx])->toEqual(1);

    // Add more events
    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 2000,
    ]);

    // Generate again - should update the same record
    $heatmap2 = $this->service->generateForTest($this->test, 'mouse_move');

    expect($heatmap2->id)->toBe($firstId);
    expect($heatmap2->data_points[$centerIdx])->toEqual(2);
    expect($heatmap2->metadata['total_events'])->toBe(2);

    // Only one heatmap record should exist for this test+type
    expect(HeatmapData::where('test_id', $this->test->id)->where('type', 'mouse_move')->count())->toBe(1);
});

it('generates all heatmap types via generateAllForTest', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    // Create mouse events of each type
    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.1,
        'y' => 0.1,
        'timestamp_ms' => 1000,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'click',
        'x' => 0.2,
        'y' => 0.2,
        'timestamp_ms' => 2000,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'scroll',
        'x' => 0.3,
        'y' => 0.3,
        'timestamp_ms' => 3000,
    ]);

    // Create eye tracking events so eye_gaze and fixation are generated
    EyeTrackingEvent::create([
        'session_id' => $session->id,
        'x' => 0.4,
        'y' => 0.4,
        'timestamp_ms' => 1000,
    ]);

    EyeFixation::create([
        'session_id' => $session->id,
        'seq_index' => 1,
        'x' => 0.4,
        'y' => 0.4,
        'start_ms' => 0,
        'end_ms' => 300,
        'duration_ms' => 300,
        'dispersion' => 0.02,
    ]);

    $heatmaps = $this->service->generateAllForTest($this->test);

    expect($heatmaps)->toHaveKeys(['mouse_move', 'click', 'scroll', 'eye_gaze', 'fixation']);

    foreach ($heatmaps as $type => $heatmap) {
        expect($heatmap)->toBeInstanceOf(HeatmapData::class);
        expect($heatmap->type)->toBe($type);
        expect($heatmap->data_points)->toHaveCount(2500);
    }

    // Verify DB records
    expect(HeatmapData::where('test_id', $this->test->id)->count())->toBe(5);
});

it('generates only mouse types when no eye tracking data exists', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    $heatmaps = $this->service->generateAllForTest($this->test);

    expect($heatmaps)->toHaveKeys(['mouse_move', 'click', 'scroll']);
    expect($heatmaps)->not->toHaveKey('eye_gaze');
    expect($heatmaps)->not->toHaveKey('fixation');
});

it('returns formatted heatmap data via getHeatmapData', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'click',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    $this->service->generateForTest($this->test, 'click');

    $data = $this->service->getHeatmapData($this->test, 'click');

    expect($data)->not->toBeNull();
    expect($data)->toHaveKeys(['type', 'data', 'session_count', 'generated_at', 'metadata']);
    expect($data['type'])->toBe('click');
    expect($data['data'])->toHaveCount(2500);
    expect($data['session_count'])->toBe(1);
    expect($data['generated_at'])->toBeString();
    expect($data['metadata'])->toBeArray();
    expect($data['metadata']['total_events'])->toBe(1);
});

it('returns null from getHeatmapData when no heatmap exists', function () {
    $data = $this->service->getHeatmapData($this->test, 'mouse_move');

    expect($data)->toBeNull();
});

it('aggregates events from multiple completed sessions', function () {
    $session1 = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    $session2 = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    // Incomplete session - events should NOT be included
    $session3 = TestSession::factory()->create([
        'test_id' => $this->test->id,
        'status' => 'started',
    ]);

    MouseEvent::create([
        'session_id' => $session1->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    MouseEvent::create([
        'session_id' => $session2->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    // This event belongs to an incomplete session
    MouseEvent::create([
        'session_id' => $session3->id,
        'event_type' => 'move',
        'x' => 0.5,
        'y' => 0.5,
        'timestamp_ms' => 1000,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'mouse_move');

    expect($heatmap->session_count)->toBe(2);
    expect($heatmap->metadata['total_events'])->toBe(2);

    $centerIdx = 25 * 50 + 25;
    expect($heatmap->data_points[$centerIdx])->toEqual(2);
});

it('clamps edge coordinates to valid grid indices', function () {
    $session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
    ]);

    // Coordinate at exact boundary (1.0, 1.0) should clamp to (49, 49)
    MouseEvent::create([
        'session_id' => $session->id,
        'event_type' => 'move',
        'x' => 1.0,
        'y' => 1.0,
        'timestamp_ms' => 1000,
    ]);

    $heatmap = $this->service->generateForTest($this->test, 'mouse_move');

    // (1.0*50)=50, clamped to 49; index = 49*50+49 = 2499
    expect($heatmap->data_points[2499])->toEqual(1);
    expect($heatmap->data_points)->toHaveCount(2500);
});
