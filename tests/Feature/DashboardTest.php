<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
});

it('shows dashboard with stats for authenticated user', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
        'status' => 'analyzed',
    ]);

    Analysis::factory()->create([
        'asset_id' => $asset->id,
        'overall_score' => 75,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->has('stats')
            ->where('stats.total_assets', 1)
            ->has('recentAssets')
            ->has('recentTests')
        );
});

it('only shows stats for current team', function () {
    $otherUser = User::factory()->withPersonalTeam()->create();

    Asset::factory()->create([
        'team_id' => $otherUser->currentTeam->id,
        'user_id' => $otherUser->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('stats.total_assets', 0)
        );
});

it('includes recent assets with latest analysis', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    Analysis::factory()->create([
        'asset_id' => $asset->id,
        'overall_score' => 80,
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('recentAssets', 1)
            ->where('recentAssets.0.id', $asset->id)
            ->has('recentAssets.0.latest_analysis')
        );
});

it('includes recent tests with completed session count', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $test = Test::factory()->create([
        'asset_id' => $asset->id,
        'team_id' => $this->team->id,
        'status' => 'active',
    ]);

    TestSession::factory()->create([
        'test_id' => $test->id,
        'status' => 'completed',
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('recentTests', 1)
            ->where('recentTests.0.completed_sessions_count', 1)
        );
});

it('requires authentication', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});
