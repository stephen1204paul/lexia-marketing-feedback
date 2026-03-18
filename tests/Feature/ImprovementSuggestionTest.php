<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\FeedbackItem;
use App\Models\User;
use App\Services\ImprovementSuggestionService;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->service = app(ImprovementSuggestionService::class);
});

describe('generate suggestions', function () {
    it('generates suggestions when asset has goal and analysis', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        $analysis = Analysis::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'complete',
            'overall_score' => 65,
            'goal_score' => 40,
            'results' => [
                'overall_score' => 65,
                'summary' => 'Needs improvement.',
                'items' => [],
                'goal_effectiveness' => [
                    'score' => 40,
                    'strengths' => ['Good color choice'],
                    'weaknesses' => ['CTA is too small', 'Low contrast'],
                    'recommendations' => ['Increase CTA size by 2x', 'Use contrasting colors for CTA'],
                ],
            ],
        ]);

        FeedbackItem::factory()->critical()->create([
            'analysis_id' => $analysis->id,
            'title' => 'CTA not prominent',
            'description' => 'The call-to-action button is hard to find.',
            'recommendation' => 'Make the CTA larger and more colorful.',
        ]);

        $suggestions = $this->service->generate($asset);

        expect($suggestions)->toBeArray()
            ->and(count($suggestions))->toBeGreaterThan(0)
            ->and(count($suggestions))->toBeLessThanOrEqual(7);

        // Each suggestion should have required keys
        foreach ($suggestions as $suggestion) {
            expect($suggestion)
                ->toHaveKeys(['id', 'priority', 'title', 'problem', 'suggestion', 'data_points', 'generation_prompt_hint']);
            expect($suggestion['priority'])->toBeIn(['critical', 'high', 'medium']);
        }
    });

    it('returns empty when asset has no goal', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        Analysis::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'complete',
        ]);

        $suggestions = $this->service->generate($asset);

        expect($suggestions)->toBeEmpty();
    });

    it('returns empty when asset has no analysis', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $suggestions = $this->service->generate($asset);

        expect($suggestions)->toBeEmpty();
    });

    it('returns empty when analysis is not complete', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        Analysis::factory()->processing()->create([
            'asset_id' => $asset->id,
        ]);

        $suggestions = $this->service->generate($asset);

        expect($suggestions)->toBeEmpty();
    });
});

describe('find competing elements', function () {
    it('identifies hotspots outside goal region', function () {
        $gridSize = 50;
        $grid = array_fill(0, $gridSize * $gridSize, 1.0);

        // Add a strong hotspot at position (5, 5) - outside goal region
        $grid[5 * $gridSize + 5] = 100.0;

        // Goal region covers cells around (35, 40) as per withGoal factory
        $goalCells = [40 * $gridSize + 35, 40 * $gridSize + 36, 41 * $gridSize + 35];

        $competing = $this->service->findCompetingElements($grid, $goalCells, $gridSize);

        expect($competing)->toBeArray()
            ->and(count($competing))->toBeGreaterThan(0)
            ->and($competing[0]['intensity'])->toBe(100.0);
    });

    it('excludes goal cells from competing elements', function () {
        $gridSize = 50;
        $grid = array_fill(0, $gridSize * $gridSize, 1.0);

        // Add hotspot inside goal region
        $goalCells = [100]; // Cell at row 2, col 0
        $grid[100] = 100.0;

        $competing = $this->service->findCompetingElements($grid, $goalCells, $gridSize);

        // The hotspot at index 100 should NOT appear since it's a goal cell
        $competingIndices = array_map(fn ($c) => (int) ($c['y'] * $gridSize) * $gridSize + (int) ($c['x'] * $gridSize), $competing);
        expect($competingIndices)->not->toContain(100);
    });
});

describe('cache suggestions', function () {
    it('saves suggestions to analysis record', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        $analysis = Analysis::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'complete',
            'results' => [
                'overall_score' => 65,
                'summary' => 'Needs work.',
                'items' => [],
                'goal_effectiveness' => [
                    'score' => 40,
                    'strengths' => [],
                    'weaknesses' => ['Weak CTA'],
                    'recommendations' => ['Improve CTA visibility'],
                ],
            ],
        ]);

        $suggestions = $this->service->generateAndCache($asset, $analysis);

        $analysis->refresh();
        expect($analysis->improvement_suggestions)->toBeArray()
            ->and($analysis->improvement_suggestions)->toBe($suggestions);
    });
});

describe('suggestions endpoint', function () {
    it('returns suggestions via API', function () {
        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        Analysis::factory()->create([
            'asset_id' => $asset->id,
            'status' => 'complete',
            'improvement_suggestions' => [
                ['id' => 'test', 'title' => 'Test suggestion', 'priority' => 'high', 'problem' => 'Test', 'suggestion' => 'Fix it', 'data_points' => [], 'generation_prompt_hint' => 'hint'],
            ],
        ]);

        $this->actingAs($this->user)
            ->getJson(route('assets.suggestions', $asset))
            ->assertOk()
            ->assertJsonCount(1, 'suggestions');
    });

    it('returns 403 for unauthorized users', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();

        $asset = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($otherUser)
            ->getJson(route('assets.suggestions', $asset))
            ->assertForbidden();
    });
});
