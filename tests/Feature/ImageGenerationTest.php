<?php

use App\Jobs\GenerateImprovedImage;
use App\Models\Analysis;
use App\Models\Asset;
use App\Models\GeneratedImage;
use App\Models\User;
use App\Notifications\ImageGenerationCompleted;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->asset = Asset::factory()->withGoal()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
        'status' => 'analyzed',
    ]);
    $this->analysis = Analysis::factory()->create([
        'asset_id' => $this->asset->id,
        'status' => 'complete',
        'overall_score' => 65,
    ]);
});

describe('generate image', function () {
    it('dispatches job for full_redesign mode', function () {
        Queue::fake();

        $this->actingAs($this->user)
            ->post(route('assets.generate-image', $this->asset), [
                'mode' => 'full_redesign',
            ])
            ->assertRedirect(route('assets.show', $this->asset));

        Queue::assertPushed(GenerateImprovedImage::class, function ($job) {
            return $job->generatedImage->mode === 'full_redesign'
                && $job->generatedImage->asset_id === $this->asset->id;
        });

        expect(GeneratedImage::count())->toBe(1);
        expect(GeneratedImage::first()->status)->toBe('queued');
    });

    it('dispatches job for edit_region mode', function () {
        Queue::fake();

        $this->actingAs($this->user)
            ->post(route('assets.generate-image', $this->asset), [
                'mode' => 'edit_region',
            ])
            ->assertRedirect(route('assets.show', $this->asset));

        Queue::assertPushed(GenerateImprovedImage::class, function ($job) {
            return $job->generatedImage->mode === 'edit_region';
        });
    });

    it('rejects when asset has no goal', function () {
        Queue::fake();

        $assetNoGoal = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        Analysis::factory()->create([
            'asset_id' => $assetNoGoal->id,
            'status' => 'complete',
        ]);

        $this->actingAs($this->user)
            ->post(route('assets.generate-image', $assetNoGoal), [
                'mode' => 'full_redesign',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    });

    it('rejects when asset has no completed analysis', function () {
        Queue::fake();

        $assetPending = Asset::factory()->withGoal()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->user)
            ->post(route('assets.generate-image', $assetPending), [
                'mode' => 'full_redesign',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    });

    it('returns 403 for unauthorized users', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();

        $this->actingAs($otherUser)
            ->post(route('assets.generate-image', $this->asset), [
                'mode' => 'full_redesign',
            ])
            ->assertForbidden();
    });

    it('validates mode parameter', function () {
        $this->actingAs($this->user)
            ->post(route('assets.generate-image', $this->asset), [
                'mode' => 'invalid_mode',
            ])
            ->assertSessionHasErrors('mode');
    });

    it('accepts optional custom prompt', function () {
        Queue::fake();

        $this->actingAs($this->user)
            ->post(route('assets.generate-image', $this->asset), [
                'mode' => 'full_redesign',
                'custom_prompt' => 'Make the CTA button red and larger.',
            ])
            ->assertRedirect();

        $generatedImage = GeneratedImage::first();
        expect($generatedImage->prompt)->toContain('Make the CTA button red and larger.');
    });
});

describe('promote', function () {
    it('creates asset with correct parent_asset_id', function () {
        Storage::fake('local');

        $generatedImage = GeneratedImage::factory()->completed()->create([
            'asset_id' => $this->asset->id,
            'analysis_id' => $this->analysis->id,
            'user_id' => $this->user->id,
        ]);

        // Create fake files
        Storage::disk('local')->put($generatedImage->file_path, 'fake-image-data');
        Storage::disk('local')->put($generatedImage->thumbnail_path, 'fake-thumb-data');

        $this->actingAs($this->user)
            ->post(route('generated-images.promote', $generatedImage))
            ->assertRedirect();

        $generatedImage->refresh();
        expect($generatedImage->promoted_asset_id)->not->toBeNull();

        $newAsset = Asset::find($generatedImage->promoted_asset_id);
        expect($newAsset)->not->toBeNull()
            ->and($newAsset->parent_asset_id)->toBe($this->asset->id);
    });

    it('inherits goal_type and goal_regions from original', function () {
        Storage::fake('local');

        $generatedImage = GeneratedImage::factory()->completed()->create([
            'asset_id' => $this->asset->id,
            'analysis_id' => $this->analysis->id,
            'user_id' => $this->user->id,
        ]);

        Storage::disk('local')->put($generatedImage->file_path, 'fake-image-data');
        Storage::disk('local')->put($generatedImage->thumbnail_path, 'fake-thumb-data');

        $this->actingAs($this->user)
            ->post(route('generated-images.promote', $generatedImage));

        $generatedImage->refresh();
        $newAsset = Asset::find($generatedImage->promoted_asset_id);

        expect($newAsset->goal_type)->toBe($this->asset->goal_type)
            ->and($newAsset->goal_regions)->toBe($this->asset->goal_regions);
    });

    it('rejects promoting incomplete generated image', function () {
        $generatedImage = GeneratedImage::factory()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
            'status' => 'queued',
        ]);

        $this->actingAs($this->user)
            ->post(route('generated-images.promote', $generatedImage))
            ->assertRedirect()
            ->assertSessionHas('error');
    });

    it('rejects promoting already promoted image', function () {
        $generatedImage = GeneratedImage::factory()->promoted()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('generated-images.promote', $generatedImage))
            ->assertRedirect()
            ->assertSessionHas('info');
    });

    it('returns 403 for unauthorized users', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();

        $generatedImage = GeneratedImage::factory()->completed()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($otherUser)
            ->post(route('generated-images.promote', $generatedImage))
            ->assertForbidden();
    });
});

describe('generated image model', function () {
    it('has url and thumbnail_url accessors', function () {
        $generatedImage = GeneratedImage::factory()->completed()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
        ]);

        expect($generatedImage->url)->not->toBeNull()
            ->and($generatedImage->thumbnail_url)->not->toBeNull();
    });

    it('has correct status helpers', function () {
        $queued = GeneratedImage::factory()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
            'status' => 'queued',
        ]);

        $completed = GeneratedImage::factory()->completed()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
        ]);

        $failed = GeneratedImage::factory()->failed()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
        ]);

        expect($queued->isProcessing())->toBeTrue()
            ->and($queued->isComplete())->toBeFalse()
            ->and($completed->isComplete())->toBeTrue()
            ->and($completed->hasFailed())->toBeFalse()
            ->and($failed->hasFailed())->toBeTrue()
            ->and($failed->isComplete())->toBeFalse();
    });
});

describe('show page includes generated images', function () {
    it('passes generated images to show page', function () {
        GeneratedImage::factory()->completed()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.show', $this->asset))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Show')
                ->has('generatedImages', 1)
                ->has('improvementSuggestions')
            );
    });
});

describe('notification', function () {
    it('sends notification on image generation completion', function () {
        $generatedImage = GeneratedImage::factory()->create([
            'asset_id' => $this->asset->id,
            'user_id' => $this->user->id,
            'status' => 'queued',
        ]);

        $notification = new ImageGenerationCompleted($generatedImage);
        $data = $notification->toArray($this->user);

        expect($data['type'])->toBe('image_generation_completed')
            ->and($data['asset_id'])->toBe($this->asset->id)
            ->and($data['generated_image_id'])->toBe($generatedImage->id);
    });
});
