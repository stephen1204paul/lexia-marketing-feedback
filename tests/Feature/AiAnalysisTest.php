<?php

use App\Jobs\AnalyzeAsset;
use App\Models\Analysis;
use App\Models\Asset;
use App\Models\FeedbackItem;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);
});

describe('trigger analysis', function () {
    it('dispatches the analyze job and sets status to processing', function () {
        Queue::fake();

        $this->actingAs($this->user)
            ->post(route('assets.analyze', $this->asset))
            ->assertRedirect(route('assets.show', $this->asset));

        Queue::assertPushed(AnalyzeAsset::class, function ($job) {
            return $job->asset->id === $this->asset->id;
        });

        $this->asset->refresh();
        expect($this->asset->status)->toBe('processing');
    });

    it('dispatches job with specified model', function () {
        Queue::fake();

        config(['ai-models.providers.anthropic.api_key' => 'test-key']);

        $this->actingAs($this->user)
            ->post(route('assets.analyze', $this->asset), [
                'model' => 'anthropic/claude-sonnet-4-20250514',
            ])
            ->assertRedirect(route('assets.show', $this->asset));

        Queue::assertPushed(AnalyzeAsset::class, function ($job) {
            return $job->model === 'anthropic/claude-sonnet-4-20250514';
        });
    });

    it('prevents duplicate analysis when one is in progress', function () {
        Queue::fake();

        Analysis::factory()->processing()->create([
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('assets.analyze', $this->asset))
            ->assertRedirect(route('assets.show', $this->asset));

        Queue::assertNothingPushed();
    });

    it('returns 403 for unauthorized users', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();

        $this->actingAs($otherUser)
            ->post(route('assets.analyze', $this->asset))
            ->assertForbidden();
    });
});

describe('evaluate', function () {
    it('dispatches multiple jobs for selected models', function () {
        Queue::fake();

        config(['ai-models.providers.anthropic.api_key' => 'test-key']);

        $models = [
            'anthropic/claude-sonnet-4-20250514',
            'anthropic/claude-haiku-4-5-20251001',
        ];

        $this->actingAs($this->user)
            ->post(route('assets.evaluate', $this->asset), [
                'models' => $models,
            ])
            ->assertRedirect(route('assets.show', $this->asset));

        Queue::assertPushed(AnalyzeAsset::class, 2);
    });

    it('validates minimum 2 models required', function () {
        Queue::fake();

        config(['ai-models.providers.anthropic.api_key' => 'test-key']);

        $this->actingAs($this->user)
            ->post(route('assets.evaluate', $this->asset), [
                'models' => ['anthropic/claude-sonnet-4-20250514'],
            ])
            ->assertSessionHasErrors('models');

        Queue::assertNothingPushed();
    });
});

describe('show page with analysis', function () {
    it('includes analysis and feedback items when complete', function () {
        $analysis = Analysis::factory()->create([
            'asset_id' => $this->asset->id,
            'status' => 'complete',
            'overall_score' => 72,
        ]);

        FeedbackItem::factory()->count(3)->create([
            'analysis_id' => $analysis->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.show', $this->asset))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Show')
                ->has('asset.latest_analysis')
                ->where('asset.latest_analysis.overall_score', 72)
                ->has('asset.latest_analysis.feedback_items', 3)
                ->has('availableModels')
                ->has('teamModel')
            );
    });
});
