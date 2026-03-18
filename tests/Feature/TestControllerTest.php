<?php

use App\Models\Asset;
use App\Models\HeatmapData;
use App\Models\Test;
use App\Models\User;
use App\Services\HeatmapService;

beforeEach(function () {
    $this->withoutVite();
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);
    $this->otherUser = User::factory()->withPersonalTeam()->create();
});

describe('index', function () {
    it('renders the Tests/Index page with paginated tests', function () {
        Test::factory()->count(3)->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.index'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Index')
                ->has('tests.data', 3)
            );
    });

    it('only shows tests belonging to the current team', function () {
        Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        // Create a test belonging to another team
        Test::factory()->create();

        $this->actingAs($this->user)
            ->get(route('tests.index'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Index')
                ->has('tests.data', 1)
            );
    });

    it('requires authentication', function () {
        $this->get(route('tests.index'))
            ->assertRedirect(route('login'));
    });
});

describe('create', function () {
    it('renders the Tests/Create page', function () {
        $this->actingAs($this->user)
            ->get(route('tests.create'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Create')
                ->has('assets')
                ->where('asset', null)
            );
    });

    it('pre-selects asset when asset_id query param is provided', function () {
        $this->actingAs($this->user)
            ->get(route('tests.create', ['asset_id' => $this->asset->id]))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Create')
                ->where('asset.id', $this->asset->id)
            );
    });

    it('returns 404 when asset_id belongs to another team', function () {
        $otherAsset = Asset::factory()->create();

        $this->actingAs($this->user)
            ->get(route('tests.create', ['asset_id' => $otherAsset->id]))
            ->assertNotFound();
    });
});

describe('store', function () {
    it('creates a test and redirects to show page', function () {
        $data = [
            'asset_id' => $this->asset->id,
            'name' => 'My Test',
            'description' => 'A test description',
            'target_testers' => 20,
        ];

        $this->actingAs($this->user)
            ->post(route('tests.store'), $data)
            ->assertRedirect();

        $this->assertDatabaseHas('tests', [
            'name' => 'My Test',
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
            'target_testers' => 20,
            'status' => 'draft',
        ]);
    });

    it('validates name is required', function () {
        $this->actingAs($this->user)
            ->post(route('tests.store'), [
                'asset_id' => $this->asset->id,
                'target_testers' => 10,
            ])
            ->assertSessionHasErrors('name');
    });

    it('validates target_testers is between 1 and 1000', function () {
        $base = [
            'asset_id' => $this->asset->id,
            'name' => 'Test',
        ];

        $this->actingAs($this->user)
            ->post(route('tests.store'), array_merge($base, ['target_testers' => 0]))
            ->assertSessionHasErrors('target_testers');

        $this->actingAs($this->user)
            ->post(route('tests.store'), array_merge($base, ['target_testers' => 1001]))
            ->assertSessionHasErrors('target_testers');
    });

    it('validates asset must exist', function () {
        $this->actingAs($this->user)
            ->post(route('tests.store'), [
                'asset_id' => 99999,
                'name' => 'Test',
                'target_testers' => 10,
            ])
            ->assertSessionHasErrors('asset_id');
    });

    it('validates asset must belong to the current team', function () {
        $otherAsset = Asset::factory()->create();

        $response = $this->actingAs($this->user)
            ->post(route('tests.store'), [
                'asset_id' => $otherAsset->id,
                'name' => 'Test',
                'target_testers' => 10,
            ]);

        // Asset exists but belongs to another team - findOrFail will 404
        $response->assertNotFound();
    });
});

describe('show', function () {
    it('renders the Tests/Show page with test data', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.show', $test))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Show')
                ->has('test')
                ->has('heatmaps')
                ->has('scanpaths')
                ->has('insights')
                ->has('goalMetrics')
            );
    });

    it('includes heatmap data when available', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        HeatmapData::create([
            'test_id' => $test->id,
            'type' => 'click',
            'data_points' => array_fill(0, 2500, 1.0),
            'session_count' => 1,
            'generated_at' => now(),
            'metadata' => ['grid_size' => 50],
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.show', $test))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Show')
                ->has('heatmaps.click')
            );
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->get(route('tests.show', $test))
            ->assertForbidden();
    });
});

describe('edit', function () {
    it('renders the Tests/Edit page', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('tests.edit', $test))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('Tests/Edit', false)
                ->has('test')
            );
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->get(route('tests.edit', $test))
            ->assertForbidden();
    });
});

describe('update', function () {
    it('updates the test and redirects to show page', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('tests.update', $test), [
                'name' => 'Updated Name',
                'description' => 'Updated description',
                'target_testers' => 50,
                'expires_at' => null,
            ])
            ->assertRedirect(route('tests.show', $test));

        $test->refresh();
        expect($test->name)->toBe('Updated Name')
            ->and($test->description)->toBe('Updated description')
            ->and($test->target_testers)->toBe(50);
    });

    it('validates name is required on update', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->put(route('tests.update', $test), [
                'name' => '',
                'target_testers' => 10,
            ])
            ->assertSessionHasErrors('name');
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->put(route('tests.update', $test), [
                'name' => 'Hacked',
                'target_testers' => 10,
            ])
            ->assertForbidden();
    });
});

describe('destroy', function () {
    it('deletes the test and redirects to index', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->delete(route('tests.destroy', $test))
            ->assertRedirect(route('tests.index'));

        $this->assertDatabaseMissing('tests', ['id' => $test->id]);
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->delete(route('tests.destroy', $test))
            ->assertForbidden();
    });
});

describe('activate', function () {
    it('sets test status to active and redirects to show', function () {
        $test = Test::factory()->draft()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->user)
            ->post(route('tests.activate', $test))
            ->assertRedirect(route('tests.show', $test));

        $test->refresh();
        expect($test->status)->toBe('active');
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->draft()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->post(route('tests.activate', $test))
            ->assertForbidden();
    });
});

describe('pause', function () {
    it('sets test status to paused and redirects to show', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->user)
            ->post(route('tests.pause', $test))
            ->assertRedirect(route('tests.show', $test));

        $test->refresh();
        expect($test->status)->toBe('paused');
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->post(route('tests.pause', $test))
            ->assertForbidden();
    });
});

describe('complete', function () {
    it('sets test status to completed and redirects to show', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
            'status' => 'active',
        ]);

        $this->actingAs($this->user)
            ->post(route('tests.complete', $test))
            ->assertRedirect(route('tests.show', $test));

        $test->refresh();
        expect($test->status)->toBe('completed');
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->post(route('tests.complete', $test))
            ->assertForbidden();
    });
});

describe('generateHeatmaps', function () {
    it('calls HeatmapService and redirects to show', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $mock = Mockery::mock(HeatmapService::class);
        $mock->shouldReceive('generateAllForTest')
            ->once()
            ->with(Mockery::on(fn ($t) => $t->id === $test->id));
        $this->app->instance(HeatmapService::class, $mock);

        $this->actingAs($this->user)
            ->post(route('tests.heatmaps.generate', $test))
            ->assertRedirect(route('tests.show', $test));
    });

    it('returns 403 for non-team members', function () {
        $test = Test::factory()->create([
            'team_id' => $this->team->id,
            'asset_id' => $this->asset->id,
        ]);

        $this->actingAs($this->otherUser)
            ->post(route('tests.heatmaps.generate', $test))
            ->assertForbidden();
    });
});
