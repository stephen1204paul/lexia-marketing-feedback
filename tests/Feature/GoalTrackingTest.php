<?php

use App\Models\Asset;
use App\Models\EyeFixation;
use App\Models\MouseEvent;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;
use App\Services\AiAnalysisService;
use App\Services\GoalTrackingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
});

describe('asset goal fields', function () {
    it('creates asset with goal_type', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'goal_type' => 'cta_click',
        ]);

        expect($asset->goal_type)->toBe('cta_click')
            ->and($asset->hasGoal())->toBeTrue();
    });

    it('updates asset with goal_type and goal_regions', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $regions = [
            ['x' => 0.7, 'y' => 0.8, 'width' => 0.25, 'height' => 0.15, 'label' => 'CTA'],
        ];

        $asset->update([
            'goal_type' => 'whatsapp_lead',
            'goal_regions' => $regions,
        ]);

        $asset->refresh();
        expect($asset->goal_type)->toBe('whatsapp_lead')
            ->and($asset->goal_regions)->toHaveCount(1)
            ->and($asset->goal_regions[0]['label'])->toBe('CTA');
    });

    it('creates asset with goal via store endpoint', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'name' => 'Test Asset',
                'file' => UploadedFile::fake()->image('test.png'),
                'goal_type' => 'cta_click',
            ])
            ->assertRedirect();

        $asset = Asset::where('team_id', $this->team->id)->latest()->first();
        expect($asset->goal_type)->toBe('cta_click');
    });

    it('validates goal_regions coordinates are 0-1 and max 5 regions', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        // Out of range
        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'Test',
                'goal_type' => 'cta_click',
                'goal_regions' => [
                    ['x' => 1.5, 'y' => 0.5, 'width' => 0.2, 'height' => 0.2, 'label' => 'test'],
                ],
            ])
            ->assertSessionHasErrors('goal_regions.0.x');

        // Too many regions
        $sixRegions = array_fill(0, 6, ['x' => 0.1, 'y' => 0.1, 'width' => 0.1, 'height' => 0.1, 'label' => 'r']);
        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'Test',
                'goal_type' => 'cta_click',
                'goal_regions' => $sixRegions,
            ])
            ->assertSessionHasErrors('goal_regions');
    });

    it('hasGoal returns false when no goal_type set', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        expect($asset->hasGoal())->toBeFalse();
    });
});

describe('GoalTrackingService', function () {
    it('computes click-through rate correctly', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $test = Test::factory()->create([
            'asset_id' => $asset->id,
            'team_id' => $this->team->id,
        ]);

        // Session 1: click inside goal region (0.8, 0.85)
        $session1 = TestSession::factory()->completed()->create(['test_id' => $test->id]);
        MouseEvent::create([
            'session_id' => $session1->id,
            'event_type' => 'click',
            'x' => 0.8,
            'y' => 0.85,
            'timestamp_ms' => 1000,
        ]);

        // Session 2: click outside goal region
        $session2 = TestSession::factory()->completed()->create(['test_id' => $test->id]);
        MouseEvent::create([
            'session_id' => $session2->id,
            'event_type' => 'click',
            'x' => 0.1,
            'y' => 0.1,
            'timestamp_ms' => 1000,
        ]);

        $service = new GoalTrackingService;
        $ctr = $service->computeClickThroughRate($test, $asset->goal_regions);

        expect($ctr)->toBe(0.5); // 1 of 2 sessions
    });

    it('computes attention rate correctly', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $test = Test::factory()->create([
            'asset_id' => $asset->id,
            'team_id' => $this->team->id,
        ]);

        // Session with fixation inside goal region
        $session = TestSession::factory()->completed()->create(['test_id' => $test->id]);
        EyeFixation::create([
            'session_id' => $session->id,
            'seq_index' => 1,
            'x' => 0.8,
            'y' => 0.85,
            'start_ms' => 500,
            'end_ms' => 700,
            'duration_ms' => 200,
            'dispersion' => 0.02,
        ]);

        $service = new GoalTrackingService;
        $rate = $service->computeAttentionRate($test, $asset->goal_regions);

        expect($rate)->toBe(1.0); // 1 of 1 sessions
    });

    it('detects point inside goal regions correctly', function () {
        $service = new GoalTrackingService;
        $regions = [
            ['x' => 0.7, 'y' => 0.8, 'width' => 0.25, 'height' => 0.15],
        ];

        expect($service->isPointInGoalRegions(0.8, 0.85, $regions))->toBeTrue()
            ->and($service->isPointInGoalRegions(0.1, 0.1, $regions))->toBeFalse()
            ->and($service->isPointInGoalRegions(0.7, 0.8, $regions))->toBeTrue() // edge
            ->and($service->isPointInGoalRegions(0.95, 0.95, $regions))->toBeTrue() // corner
            ->and($service->isPointInGoalRegions(0.96, 0.95, $regions))->toBeFalse(); // just outside
    });

    it('returns empty metrics when no regions', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $test = Test::factory()->create([
            'asset_id' => $asset->id,
            'team_id' => $this->team->id,
        ]);

        $service = new GoalTrackingService;
        $metrics = $service->computeMetrics($test, $asset);

        expect($metrics['goal_score'])->toBe(0);
    });
});

describe('AI analysis with goals', function () {
    it('includes goal_effectiveness in response when asset has goal', function () {
        Storage::disk('local')->put('test/goal-image.png', 'fake-png-content');
        config(['ai-models.providers.anthropic.api_key' => 'test-key']);

        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/goal-image.png',
        ]);

        $apiResponse = [
            'content' => [[
                'type' => 'text',
                'text' => json_encode([
                    'overall_score' => 70,
                    'summary' => 'Good CTA placement.',
                    'items' => [],
                    'goal_effectiveness' => [
                        'score' => 85,
                        'strengths' => ['CTA is prominent'],
                        'weaknesses' => ['Color could be bolder'],
                        'recommendations' => ['Use contrasting color'],
                    ],
                ]),
            ]],
        ];

        Http::fake([
            'api.anthropic.com/*' => Http::response($apiResponse),
        ]);

        $service = new AiAnalysisService;
        $analysis = $service->analyze($asset, 'anthropic/claude-sonnet-4-20250514');

        expect($analysis->goal_score)->toBe(85)
            ->and($analysis->results['goal_effectiveness']['strengths'])->toHaveCount(1);
    });

    it('omits goal_score when asset has no goal', function () {
        Storage::disk('local')->put('test/no-goal.png', 'fake-png-content');
        config(['ai-models.providers.anthropic.api_key' => 'test-key']);

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/no-goal.png',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'overall_score' => 75,
                        'summary' => 'Standard analysis.',
                        'items' => [],
                    ]),
                ]],
            ]),
        ]);

        $service = new AiAnalysisService;
        $analysis = $service->analyze($asset, 'anthropic/claude-sonnet-4-20250514');

        expect($analysis->goal_score)->toBeNull();
    });
});

describe('goal metrics in show page', function () {
    it('passes goalMetrics to asset show page when applicable', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        $test = Test::factory()->create([
            'asset_id' => $asset->id,
            'team_id' => $this->team->id,
        ]);

        $session = TestSession::factory()->completed()->create(['test_id' => $test->id]);
        MouseEvent::create([
            'session_id' => $session->id,
            'event_type' => 'click',
            'x' => 0.8,
            'y' => 0.85,
            'timestamp_ms' => 1000,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.show', $asset))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Show')
                ->has('goalMetrics')
                ->where('goalMetrics.click_through_rate', 1)
            );
    });
});
