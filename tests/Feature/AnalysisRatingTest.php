<?php

use App\Models\Analysis;
use App\Models\Asset;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;
    $this->asset = Asset::factory()->create([
        'team_id' => $this->team->id,
        'user_id' => $this->user->id,
    ]);
    $this->analysis = Analysis::factory()->create([
        'asset_id' => $this->asset->id,
        'status' => 'complete',
    ]);
});

it('allows team member to rate an analysis', function () {
    $this->actingAs($this->user)
        ->put(route('analyses.rating.update', $this->analysis), [
            'rating' => 1,
            'rating_notes' => 'Great analysis',
        ])
        ->assertRedirect();

    $this->analysis->refresh();
    expect($this->analysis->rating)->toBe(1);
    expect($this->analysis->rating_notes)->toBe('Great analysis');
});

it('allows thumbs down rating', function () {
    $this->actingAs($this->user)
        ->put(route('analyses.rating.update', $this->analysis), [
            'rating' => -1,
        ])
        ->assertRedirect();

    $this->analysis->refresh();
    expect($this->analysis->rating)->toBe(-1);
});

it('validates rating values', function () {
    $this->actingAs($this->user)
        ->put(route('analyses.rating.update', $this->analysis), [
            'rating' => 5,
        ])
        ->assertSessionHasErrors('rating');
});

it('prevents unauthorized users from rating', function () {
    $otherUser = User::factory()->withPersonalTeam()->create();

    $this->actingAs($otherUser)
        ->put(route('analyses.rating.update', $this->analysis), [
            'rating' => 1,
        ])
        ->assertForbidden();
});
