<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
});

describe('portfolio', function () {
    it('renders the portfolio page with team assets', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'status' => 'analyzed',
        ]);

        Analysis::factory()->create([
            'asset_id' => $asset->id,
            'overall_score' => 85,
            'status' => 'complete',
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.portfolio'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Portfolio')
                ->has('assets', 1)
                ->where('assets.0.id', $asset->id)
                ->where('assets.0.latest_score', 85)
                ->has('assets.0.score_history')
            );
    });

    it('includes score trajectories from completed analyses', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        Analysis::factory()->create([
            'asset_id' => $asset->id,
            'overall_score' => 60,
            'status' => 'complete',
            'created_at' => now()->subDay(),
        ]);

        Analysis::factory()->create([
            'asset_id' => $asset->id,
            'overall_score' => 80,
            'status' => 'complete',
            'created_at' => now(),
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.portfolio'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('assets.0.score_history', [60, 80])
            );
    });

    it('excludes assets from other teams', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();

        Asset::factory()->create([
            'team_id' => $otherUser->currentTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.portfolio'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('assets', 0)
            );
    });

    it('requires authentication', function () {
        $this->get(route('assets.portfolio'))
            ->assertRedirect(route('login'));
    });
});

describe('index', function () {
    it('renders the index page with paginated team assets', function () {
        Asset::factory()->count(3)->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Index')
                ->has('assets.data', 3)
            );
    });

    it('only shows assets belonging to current team', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();

        Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        Asset::factory()->create([
            'team_id' => $otherUser->currentTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('assets.data', 1)
            );
    });

    it('paginates results', function () {
        Asset::factory()->count(15)->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('assets.data', 12)
            );
    });

    it('requires authentication', function () {
        $this->get(route('assets.index'))
            ->assertRedirect(route('login'));
    });
});

describe('create', function () {
    it('renders the create page', function () {
        $this->actingAs($this->user)
            ->get(route('assets.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Create')
                ->where('parentAsset', null)
            );
    });

    it('passes parent asset when parent_id query param is provided', function () {
        $parentAsset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.create', ['parent_id' => $parentAsset->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Create')
                ->where('parentAsset.id', $parentAsset->id)
            );
    });

    it('does not pass parent asset from another team', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();
        $otherAsset = Asset::factory()->create([
            'team_id' => $otherUser->currentTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.create', ['parent_id' => $otherAsset->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('parentAsset', null)
            );
    });

    it('requires authentication', function () {
        $this->get(route('assets.create'))
            ->assertRedirect(route('login'));
    });
});

describe('store', function () {
    it('uploads a file asset successfully', function () {
        Storage::fake('assets');

        $file = UploadedFile::fake()->image('test.png', 800, 600);

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
                'name' => 'My Test Asset',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'name' => 'My Test Asset',
        ]);
    });

    it('uploads a url asset successfully', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'url',
                'url' => 'https://example.com',
                'name' => 'Example Site',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'name' => 'Example Site',
            'type' => 'url',
            'original_url' => 'https://example.com',
        ]);
    });

    it('validates type is required', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [])
            ->assertSessionHasErrors('type');
    });

    it('validates type must be file or url', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'invalid',
            ])
            ->assertSessionHasErrors('type');
    });

    it('validates file is required when type is file', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
            ])
            ->assertSessionHasErrors('file');
    });

    it('validates file max size', function () {
        Storage::fake('assets');

        $file = UploadedFile::fake()->create('large.png', 11000, 'image/png');

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
            ])
            ->assertSessionHasErrors('file');
    });

    it('validates file mime types', function () {
        Storage::fake('assets');

        $file = UploadedFile::fake()->create('document.exe', 100, 'application/x-msdownload');

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
            ])
            ->assertSessionHasErrors('file');
    });

    it('validates url is required when type is url', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'url',
            ])
            ->assertSessionHasErrors('url');
    });

    it('validates url format', function () {
        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'url',
                'url' => 'not-a-url',
            ])
            ->assertSessionHasErrors('url');
    });

    it('validates parent_asset_id exists', function () {
        Storage::fake('assets');

        $file = UploadedFile::fake()->image('test.png', 800, 600);

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
                'parent_asset_id' => 99999,
            ])
            ->assertSessionHasErrors('parent_asset_id');
    });

    it('accepts valid parent_asset_id', function () {
        Storage::fake('assets');

        $parentAsset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $file = UploadedFile::fake()->image('revision.png', 800, 600);

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
                'parent_asset_id' => $parentAsset->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'parent_asset_id' => $parentAsset->id,
        ]);
    });

    it('accepts valid goal_type', function () {
        Storage::fake('assets');

        $file = UploadedFile::fake()->image('test.png', 800, 600);

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
                'goal_type' => 'cta_click',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'goal_type' => 'cta_click',
        ]);
    });

    it('rejects invalid goal_type', function () {
        Storage::fake('assets');

        $file = UploadedFile::fake()->image('test.png', 800, 600);

        $this->actingAs($this->user)
            ->post(route('assets.store'), [
                'type' => 'file',
                'file' => $file,
                'goal_type' => 'invalid_goal',
            ])
            ->assertSessionHasErrors('goal_type');
    });

    it('requires authentication', function () {
        $this->post(route('assets.store'), [])
            ->assertRedirect(route('login'));
    });
});

describe('edit', function () {
    it('renders the edit page for authorized user', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.edit', $asset))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Assets/Edit')
                ->where('asset.id', $asset->id)
            );
    });

    it('returns 403 for non-team member', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();
        $asset = Asset::factory()->create([
            'team_id' => $otherUser->currentTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('assets.edit', $asset))
            ->assertForbidden();
    });

    it('requires authentication', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('assets.edit', $asset))
            ->assertRedirect(route('login'));
    });
});

describe('update', function () {
    it('updates asset name for authorized user', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
            'name' => 'Old Name',
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'New Name',
            ])
            ->assertRedirect(route('assets.show', $asset))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'New Name',
        ]);
    });

    it('updates goal_type', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => $asset->name,
                'goal_type' => 'whatsapp_lead',
            ])
            ->assertRedirect(route('assets.show', $asset));

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'goal_type' => 'whatsapp_lead',
        ]);
    });

    it('updates goal_regions', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $regions = [
            ['x' => 0.1, 'y' => 0.2, 'width' => 0.3, 'height' => 0.4, 'label' => 'CTA Button'],
        ];

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => $asset->name,
                'goal_regions' => $regions,
            ])
            ->assertRedirect(route('assets.show', $asset));

        $asset->refresh();
        expect($asset->goal_regions)->toHaveCount(1);
        expect($asset->goal_regions[0]['label'])->toBe('CTA Button');
    });

    it('validates name is required', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => '',
            ])
            ->assertSessionHasErrors('name');
    });

    it('validates goal_type must be valid', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'Test',
                'goal_type' => 'invalid',
            ])
            ->assertSessionHasErrors('goal_type');
    });

    it('validates goal_regions max count', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $regions = array_fill(0, 6, [
            'x' => 0.1, 'y' => 0.2, 'width' => 0.3, 'height' => 0.4,
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'Test',
                'goal_regions' => $regions,
            ])
            ->assertSessionHasErrors('goal_regions');
    });

    it('validates goal_region coordinate bounds', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'Test',
                'goal_regions' => [
                    ['x' => 2.0, 'y' => 0.2, 'width' => 0.3, 'height' => 0.4],
                ],
            ])
            ->assertSessionHasErrors('goal_regions.0.x');
    });

    it('returns 403 for non-team member', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();
        $asset = Asset::factory()->create([
            'team_id' => $otherUser->currentTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('assets.update', $asset), [
                'name' => 'Hacked',
            ])
            ->assertForbidden();
    });

    it('requires authentication', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->put(route('assets.update', $asset), ['name' => 'Test'])
            ->assertRedirect(route('login'));
    });
});

describe('destroy', function () {
    it('deletes an asset for authorized user', function () {
        Storage::fake('assets');

        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->actingAs($this->user)
            ->delete(route('assets.destroy', $asset))
            ->assertRedirect(route('assets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('assets', [
            'id' => $asset->id,
        ]);
    });

    it('returns 403 for non-team member', function () {
        $otherUser = User::factory()->withPersonalTeam()->create();
        $asset = Asset::factory()->create([
            'team_id' => $otherUser->currentTeam->id,
            'user_id' => $otherUser->id,
        ]);

        $this->actingAs($this->user)
            ->delete(route('assets.destroy', $asset))
            ->assertForbidden();

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
        ]);
    });

    it('requires authentication', function () {
        $asset = Asset::factory()->create([
            'team_id' => $this->team->id,
            'user_id' => $this->user->id,
        ]);

        $this->delete(route('assets.destroy', $asset))
            ->assertRedirect(route('login'));
    });
});
