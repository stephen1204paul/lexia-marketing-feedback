<?php

use App\Models\Asset;
use App\Models\EyeFixation;
use App\Models\EyeTrackingEvent;
use App\Models\MouseEvent;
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

    $this->test = Test::factory()->create([
        'asset_id' => $this->asset->id,
        'team_id' => $this->team->id,
        'status' => 'active',
    ]);

    $this->session = TestSession::factory()->completed()->create([
        'test_id' => $this->test->id,
        'duration_ms' => 30000,
    ]);
});

it('shows replay page for completed session', function () {
    $this->actingAs($this->user)
        ->get(route('sessions.replay', $this->session))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Tests/SessionReplay')
            ->has('session')
            ->has('test')
            ->has('assetUrl')
            ->where('session.id', $this->session->id)
        );
});

it('returns timeline events as JSON', function () {
    EyeTrackingEvent::insert([
        ['session_id' => $this->session->id, 'x' => 0.5, 'y' => 0.3, 'timestamp_ms' => 100, 'fixation' => false, 'confidence' => 0.8],
        ['session_id' => $this->session->id, 'x' => 0.6, 'y' => 0.4, 'timestamp_ms' => 200, 'fixation' => true, 'confidence' => 0.9],
    ]);

    MouseEvent::insert([
        ['session_id' => $this->session->id, 'event_type' => 'move', 'x' => 0.5, 'y' => 0.5, 'timestamp_ms' => 150],
        ['session_id' => $this->session->id, 'event_type' => 'click', 'x' => 0.5, 'y' => 0.5, 'timestamp_ms' => 300],
    ]);

    EyeFixation::create([
        'session_id' => $this->session->id,
        'seq_index' => 0,
        'x' => 0.55,
        'y' => 0.35,
        'start_ms' => 100,
        'end_ms' => 400,
        'duration_ms' => 300,
        'dispersion' => 0.02,
        'avg_confidence' => 0.85,
    ]);

    $this->actingAs($this->user)
        ->getJson(route('sessions.replay.events', $this->session))
        ->assertOk()
        ->assertJsonStructure([
            'timeline',
            'fixations',
            'duration',
            'event_counts' => ['gaze', 'mouse', 'fixations'],
        ])
        ->assertJsonPath('event_counts.gaze', 2)
        ->assertJsonPath('event_counts.mouse', 2)
        ->assertJsonPath('event_counts.fixations', 1)
        ->assertJsonPath('duration', 30000);
});

it('returns events sorted by timestamp', function () {
    EyeTrackingEvent::insert([
        ['session_id' => $this->session->id, 'x' => 0.1, 'y' => 0.1, 'timestamp_ms' => 500, 'fixation' => false, 'confidence' => 0.5],
    ]);

    MouseEvent::insert([
        ['session_id' => $this->session->id, 'event_type' => 'move', 'x' => 0.2, 'y' => 0.2, 'timestamp_ms' => 100],
    ]);

    $response = $this->actingAs($this->user)
        ->getJson(route('sessions.replay.events', $this->session))
        ->assertOk();

    $timeline = $response->json('timeline');
    expect($timeline[0]['t'])->toBe(100);
    expect($timeline[1]['t'])->toBe(500);
});

it('prevents unauthorized access to replay', function () {
    $otherUser = User::factory()->withPersonalTeam()->create();

    $this->actingAs($otherUser)
        ->get(route('sessions.replay', $this->session))
        ->assertForbidden();
});

it('prevents unauthorized access to events endpoint', function () {
    $otherUser = User::factory()->withPersonalTeam()->create();

    $this->actingAs($otherUser)
        ->getJson(route('sessions.replay.events', $this->session))
        ->assertForbidden();
});

it('requires authentication', function () {
    $this->get(route('sessions.replay', $this->session))
        ->assertRedirect(route('login'));
});
