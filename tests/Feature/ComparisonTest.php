<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\HeatmapData;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;

    $this->asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);
});

it('shows comparison page with both AI and real data', function () {
    // AI analysis
    $analysis = Analysis::factory()->create([
        'asset_id' => $this->asset->id,
        'type' => 'ai_prediction',
        'status' => 'complete',
        'overall_score' => 72,
    ]);

    // Real data
    $test = Test::factory()->create([
        'asset_id' => $this->asset->id,
        'team_id' => $this->team->id,
    ]);

    TestSession::factory()->completed()->create(['test_id' => $test->id]);

    HeatmapData::create([
        'test_id' => $test->id,
        'type' => 'eye_gaze',
        'data_points' => array_fill(0, 2500, 0.0),
        'session_count' => 1,
        'metadata' => ['grid_size' => 50, 'total_events' => 100, 'max_intensity' => 5],
        'generated_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->get(route('assets.comparison', $this->asset))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Assets/Comparison')
            ->has('aiAnalysis')
            ->has('heatmaps')
            ->has('realDataStats')
            ->where('aiAnalysis.overall_score', 72)
            ->where('realDataStats.total_sessions', 1)
        );
});

it('shows comparison page with only AI data', function () {
    Analysis::factory()->create([
        'asset_id' => $this->asset->id,
        'type' => 'ai_prediction',
        'status' => 'complete',
    ]);

    $this->actingAs($this->user)
        ->get(route('assets.comparison', $this->asset))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Assets/Comparison')
            ->has('aiAnalysis')
            ->where('realDataStats.total_sessions', 0)
        );
});

it('shows comparison page with only real data', function () {
    $test = Test::factory()->create([
        'asset_id' => $this->asset->id,
        'team_id' => $this->team->id,
    ]);

    TestSession::factory()->completed()->create(['test_id' => $test->id]);

    HeatmapData::create([
        'test_id' => $test->id,
        'type' => 'click',
        'data_points' => array_fill(0, 2500, 0.0),
        'session_count' => 1,
        'metadata' => ['grid_size' => 50, 'total_events' => 50, 'max_intensity' => 3],
        'generated_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->get(route('assets.comparison', $this->asset))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Assets/Comparison')
            ->where('aiAnalysis', null)
            ->where('realDataStats.total_sessions', 1)
        );
});

it('prevents unauthorized access', function () {
    $otherUser = User::factory()->withPersonalTeam()->create();

    $this->actingAs($otherUser)
        ->get(route('assets.comparison', $this->asset))
        ->assertForbidden();
});

it('requires authentication', function () {
    $this->get(route('assets.comparison', $this->asset))
        ->assertRedirect(route('login'));
});
