<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Models\Contribution;

it('returns the most recent page newest-first with a cursor', function () {
    Contribution::factory()->count(35)->sequence(
        fn ($s) => ['external_ref' => 'pr:'.$s->index, 'occurred_at' => now()->subMinutes($s->index)],
    )->create(['type' => ContributionType::Pr, 'repo' => 'he4rt/site']);

    $response = $this->getJson('/api/v1/feed');

    $response->assertOk()
        ->assertJsonCount(30, 'data')
        ->assertJsonStructure(['data' => [['id', 'type', 'actor' => ['login', 'avatar_url'], 'repo' => ['name', 'url'], 'title', 'target_url', 'occurred_at']], 'meta' => ['next_cursor']]);

    expect($response->json('meta.next_cursor'))->not->toBeNull();
});

it('filters by type and repo', function () {
    Contribution::factory()->create(['type' => ContributionType::Pr, 'repo' => 'he4rt/a', 'external_ref' => 'pr:1']);
    Contribution::factory()->create(['type' => ContributionType::Issue, 'repo' => 'he4rt/a', 'external_ref' => 'issue:1']);
    Contribution::factory()->create(['type' => ContributionType::Pr, 'repo' => 'he4rt/b', 'external_ref' => 'pr:2']);

    expect($this->getJson('/api/v1/feed?types=pr')->json('data'))->toHaveCount(2);
    expect($this->getJson('/api/v1/feed?repo=he4rt/a')->json('data'))->toHaveCount(2);
    expect($this->getJson('/api/v1/feed?types=pr&repo=he4rt/a')->json('data'))->toHaveCount(1);
});

it('searches titles via q', function () {
    Contribution::factory()->create(['external_ref' => 'pr:1', 'metadata' => ['title' => 'Corrige login']]);
    Contribution::factory()->create(['external_ref' => 'pr:2', 'metadata' => ['title' => 'Atualiza README']]);

    expect($this->getJson('/api/v1/feed?q=login')->json('data'))->toHaveCount(1);
});

it('renders a contribution with null metadata without error', function () {
    Contribution::factory()->create(['metadata' => null]);

    $this->getJson('/api/v1/feed')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});
