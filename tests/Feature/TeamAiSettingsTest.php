<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->withPersonalTeam()->create();
    $this->team = $this->user->currentTeam;

    config(['ai-models.providers.anthropic.api_key' => 'test-key']);
});

it('allows team owner to update ai model', function () {
    $this->actingAs($this->user)
        ->put(route('teams.ai-settings.update', $this->team), [
            'ai_model' => 'anthropic/claude-sonnet-4-20250514',
        ])
        ->assertRedirect();

    $this->team->refresh();
    expect($this->team->ai_model)->toBe('anthropic/claude-sonnet-4-20250514');
});

it('rejects invalid model names', function () {
    $this->actingAs($this->user)
        ->put(route('teams.ai-settings.update', $this->team), [
            'ai_model' => 'invalid/model-name',
        ])
        ->assertSessionHasErrors('ai_model');
});

it('prevents non-owner from updating', function () {
    $member = User::factory()->withPersonalTeam()->create();
    $this->team->users()->attach($member, ['role' => 'editor']);

    $this->actingAs($member)
        ->put(route('teams.ai-settings.update', $this->team), [
            'ai_model' => 'anthropic/claude-sonnet-4-20250514',
        ])
        ->assertForbidden();
});

it('uses default model when ai_model is null', function () {
    config(['ai-models.default' => 'anthropic/claude-sonnet-4-20250514']);

    expect($this->team->ai_model)->toBeNull();
    expect($this->team->aiModel())->toBe('anthropic/claude-sonnet-4-20250514');
});
