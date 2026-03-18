<?php

use App\Models\Asset;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);
    $this->test = Test::factory()->create([
        'asset_id' => $this->asset->id,
        'team_id' => $this->team->id,
    ]);
});

describe('landing page', function () {
    it('shows the landing page for an active test', function () {
        $response = $this->get(route('tester.landing', $this->test->share_token));

        $response->assertSuccessful();
        $response->assertInertia(fn ($page) => $page
            ->component('Tester/Landing')
            ->has('test')
            ->where('test.id', $this->test->id)
        );
    });

    it('returns 403 for a draft test', function () {
        $this->test->update(['status' => 'draft']);

        $response = $this->get(route('tester.landing', $this->test->share_token));

        $response->assertForbidden();
    });

    it('returns 403 for an expired test', function () {
        $this->test->update(['expires_at' => now()->subDay()]);

        $response = $this->get(route('tester.landing', $this->test->share_token));

        $response->assertForbidden();
    });

    it('returns 403 when target testers reached', function () {
        $this->test->update(['target_testers' => 1]);
        TestSession::factory()->completed()->create(['test_id' => $this->test->id]);

        $response = $this->get(route('tester.landing', $this->test->share_token));

        $response->assertForbidden();
    });

    it('returns 404 for an invalid share token', function () {
        $response = $this->get(route('tester.landing', 'invalid-token'));

        $response->assertNotFound();
    });
});

describe('start session', function () {
    it('creates a new test session', function () {
        $response = $this->postJson(route('tester.session.start', $this->test->share_token), [
            'screen_width' => 1920,
            'screen_height' => 1080,
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure(['session_id', 'tester_token']);

        $this->assertDatabaseHas('test_sessions', [
            'test_id' => $this->test->id,
            'status' => 'started',
        ]);
    });

    it('returns 403 for an inactive test', function () {
        $this->test->update(['status' => 'draft']);

        $response = $this->postJson(route('tester.session.start', $this->test->share_token), [
            'screen_width' => 1920,
            'screen_height' => 1080,
        ]);

        $response->assertForbidden();
    });

    it('returns 403 for an expired test', function () {
        $this->test->update(['expires_at' => now()->subDay()]);

        $response = $this->postJson(route('tester.session.start', $this->test->share_token), [
            'screen_width' => 1920,
            'screen_height' => 1080,
        ]);

        $response->assertForbidden();
    });
});

describe('session page', function () {
    it('renders the session page with valid session', function () {
        $session = TestSession::factory()->create(['test_id' => $this->test->id]);

        $response = $this->get(route('tester.session', $this->test->share_token).'?session_id='.$session->id);

        $response->assertSuccessful();
        $response->assertInertia(fn ($page) => $page
            ->component('Tester/Session')
            ->has('test')
            ->where('sessionId', $session->id)
            ->where('shareToken', $this->test->share_token)
        );
    });

    it('returns 403 for a session belonging to a different test', function () {
        $otherTest = Test::factory()->create([
            'asset_id' => $this->asset->id,
            'team_id' => $this->team->id,
        ]);
        $session = TestSession::factory()->create(['test_id' => $otherTest->id]);

        $response = $this->get(route('tester.session', $this->test->share_token).'?session_id='.$session->id);

        $response->assertForbidden();
    });
});

describe('complete session', function () {
    it('marks a session as completed', function () {
        $session = TestSession::factory()->create(['test_id' => $this->test->id]);

        $response = $this->postJson(route('tester.session.complete', $this->test->share_token), [
            'session_id' => $session->id,
            'duration_ms' => 60000,
        ]);

        $response->assertSuccessful();

        $session->refresh();
        expect($session->status)->toBe('completed');
        expect($session->duration_ms)->toBe(60000);
        expect($session->completed_at)->not->toBeNull();
    });

    it('validates required fields', function () {
        $response = $this->postJson(route('tester.session.complete', $this->test->share_token), []);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['session_id', 'duration_ms']);
    });
});
