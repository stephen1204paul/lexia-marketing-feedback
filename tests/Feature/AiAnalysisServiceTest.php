<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\User;
use App\Services\AiAnalysisService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->service = new AiAnalysisService;
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;

    config(['ai-models.providers.anthropic.api_key' => 'test-key']);
});

describe('resolveImage', function () {
    it('returns valid base64 for image assets', function () {
        Storage::disk('local')->put('test/image.png', 'fake-png-content');

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/image.png',
        ]);

        $result = $this->service->resolveImage($asset);

        expect($result)->toHaveKeys(['data', 'media_type'])
            ->and($result['data'])->toBe(base64_encode('fake-png-content'))
            ->and($result['media_type'])->toBe('image/png');
    });

    it('throws for missing file', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'nonexistent/file.png',
        ]);

        expect(fn () => $this->service->resolveImage($asset))
            ->toThrow(RuntimeException::class, 'Asset file not found');
    });
});

describe('createFeedbackItems', function () {
    it('creates correct records from parsed response', function () {
        $analysis = Analysis::factory()->create([
            'asset_id' => Asset::factory()->create([
                'team_id' => $this->team->id,
                'user_id' => $this->user->id,
            ])->id,
        ]);

        $items = [
            [
                'category' => 'technical',
                'severity' => 'critical',
                'title' => 'Low contrast text',
                'description' => 'Body text has low contrast ratio.',
                'recommendation' => 'Use a darker text color.',
                'score_impact' => 15,
            ],
            [
                'category' => 'cultural',
                'severity' => 'suggestion',
                'title' => 'Add WhatsApp CTA',
                'description' => 'No WhatsApp contact visible.',
                'recommendation' => 'Add a WhatsApp button.',
                'score_impact' => 10,
            ],
        ];

        $this->service->createFeedbackItems($analysis, $items);

        expect($analysis->feedbackItems)->toHaveCount(2);
        expect($analysis->feedbackItems[0]->title)->toBe('Low contrast text');
        expect($analysis->feedbackItems[0]->order)->toBe(0);
        expect($analysis->feedbackItems[1]->category)->toBe('cultural');
        expect($analysis->feedbackItems[1]->order)->toBe(1);
    });
});

describe('analyze', function () {
    it('handles invalid JSON response gracefully', function () {
        Storage::disk('local')->put('test/image.png', 'fake-png-content');

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/image.png',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'not valid json']],
            ]),
        ]);

        expect(fn () => $this->service->analyze($asset, 'anthropic/claude-sonnet-4-20250514'))
            ->toThrow(RuntimeException::class, 'Failed to parse AI response');

        $analysis = Analysis::where('asset_id', $asset->id)->first();
        expect($analysis->status)->toBe('failed');
        expect($analysis->model)->toBe('anthropic/claude-sonnet-4-20250514');
    });

    it('creates analysis with feedback items on success', function () {
        Storage::disk('local')->put('test/image.png', 'fake-png-content');

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/image.png',
        ]);

        $apiResponse = [
            'content' => [[
                'type' => 'text',
                'text' => json_encode([
                    'overall_score' => 65,
                    'summary' => 'Decent asset with room for improvement.',
                    'items' => [
                        [
                            'category' => 'technical',
                            'severity' => 'warning',
                            'title' => 'Image quality',
                            'description' => 'Image could be sharper.',
                            'recommendation' => 'Use higher resolution.',
                            'score_impact' => 8,
                        ],
                    ],
                ]),
            ]],
        ];

        Http::fake([
            'api.anthropic.com/*' => Http::response($apiResponse),
        ]);

        $analysis = $this->service->analyze($asset, 'anthropic/claude-sonnet-4-20250514');

        expect($analysis->status)->toBe('complete')
            ->and($analysis->overall_score)->toBe(65)
            ->and($analysis->model)->toBe('anthropic/claude-sonnet-4-20250514')
            ->and($analysis->feedbackItems)->toHaveCount(1)
            ->and($analysis->feedbackItems[0]->title)->toBe('Image quality');

        $asset->refresh();
        expect($asset->status)->toBe('analyzed');
    });

    it('uses team default model when none specified', function () {
        Storage::disk('local')->put('test/image.png', 'fake-png-content');

        $this->team->update(['ai_model' => 'anthropic/claude-haiku-4-5-20251001']);

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/image.png',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'overall_score' => 70,
                        'summary' => 'Good.',
                        'items' => [],
                    ]),
                ]],
            ]),
        ]);

        $analysis = $this->service->analyze($asset);

        expect($analysis->model)->toBe('anthropic/claude-haiku-4-5-20251001');
    });

    it('calls openrouter provider correctly', function () {
        Storage::disk('local')->put('test/image.png', 'fake-png-content');

        config(['ai-models.providers.openrouter.api_key' => 'or-test-key']);

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'file_path' => 'test/image.png',
        ]);

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'overall_score' => 80,
                            'summary' => 'Great asset.',
                            'items' => [],
                        ]),
                    ],
                ]],
            ]),
        ]);

        $analysis = $this->service->analyze($asset, 'openrouter/openai/gpt-4o');

        expect($analysis->status)->toBe('complete')
            ->and($analysis->overall_score)->toBe(80)
            ->and($analysis->model)->toBe('openrouter/openai/gpt-4o');
    });
});
