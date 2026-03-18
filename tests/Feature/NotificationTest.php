<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;
use App\Notifications\AnalysisCompleted;
use App\Notifications\TestSessionCompleted;
use App\Notifications\TestTargetReached;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
});

it('can view notifications index page', function () {
    $this->actingAs($this->user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Notifications/Index')
            ->has('notifications')
        );
});

it('shows analysis completed notification', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $analysis = Analysis::factory()->create([
        'asset_id' => $asset->id,
        'overall_score' => 75,
        'status' => 'complete',
        'model' => 'anthropic/claude-sonnet-4-20250514',
    ]);

    $this->user->notify(new AnalysisCompleted($asset, $analysis));

    expect($this->user->unreadNotifications()->count())->toBe(1);

    $notification = $this->user->notifications->first();
    expect($notification->data['type'])->toBe('analysis_completed');
    expect($notification->data['asset_id'])->toBe($asset->id);
    expect($notification->data['score'])->toBe(75);
});

it('shows test session completed notification', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $test = Test::factory()->create([
        'asset_id' => $asset->id,
        'team_id' => $this->team->id,
        'target_testers' => 10,
    ]);

    $session = TestSession::factory()->create([
        'test_id' => $test->id,
        'status' => 'completed',
    ]);

    $this->user->notify(new TestSessionCompleted($test, $session, 3));

    $notification = $this->user->notifications->first();
    expect($notification->data['type'])->toBe('session_completed');
    expect($notification->data['completed_count'])->toBe(3);
    expect($notification->data['target_testers'])->toBe(10);
});

it('shows test target reached notification', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $test = Test::factory()->create([
        'asset_id' => $asset->id,
        'team_id' => $this->team->id,
        'target_testers' => 5,
    ]);

    $this->user->notify(new TestTargetReached($test));

    $notification = $this->user->notifications->first();
    expect($notification->data['type'])->toBe('target_reached');
    expect($notification->data['target_testers'])->toBe(5);
});

it('can mark a notification as read', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $analysis = Analysis::factory()->create([
        'asset_id' => $asset->id,
        'overall_score' => 80,
        'status' => 'complete',
    ]);

    $this->user->notify(new AnalysisCompleted($asset, $analysis));
    $notification = $this->user->notifications->first();

    $this->actingAs($this->user)
        ->post(route('notifications.read', $notification->id))
        ->assertOk();

    expect($this->user->fresh()->unreadNotifications()->count())->toBe(0);
});

it('can mark all notifications as read', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $analysis = Analysis::factory()->create([
        'asset_id' => $asset->id,
        'overall_score' => 80,
        'status' => 'complete',
    ]);

    $this->user->notify(new AnalysisCompleted($asset, $analysis));
    $this->user->notify(new AnalysisCompleted($asset, $analysis));

    expect($this->user->unreadNotifications()->count())->toBe(2);

    $this->actingAs($this->user)
        ->post(route('notifications.read-all'))
        ->assertOk();

    expect($this->user->fresh()->unreadNotifications()->count())->toBe(0);
});

it('shares unread notification count via inertia', function () {
    $asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);

    $analysis = Analysis::factory()->create([
        'asset_id' => $asset->id,
        'overall_score' => 80,
        'status' => 'complete',
    ]);

    $this->user->notify(new AnalysisCompleted($asset, $analysis));

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('unreadNotificationCount', 1)
        );
});

it('includes prompts for unanalyzed assets', function () {
    Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
        'status' => 'pending',
    ]);

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('prompts')
            ->where('prompts.0.type', 'unanalyzed')
        );
});

it('requires authentication for notifications', function () {
    $this->get(route('notifications.index'))
        ->assertRedirect(route('login'));
});
