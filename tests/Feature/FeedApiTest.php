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

it('cursor-follow returns disjoint pages with no overlap or skips', function () {
    Contribution::factory()->count(35)->sequence(
        fn ($s) => ['external_ref' => 'pr:'.$s->index, 'occurred_at' => now()->subMinutes($s->index)],
    )->create(['type' => ContributionType::Pr, 'repo' => 'he4rt/site']);

    $page1 = $this->getJson('/api/v1/feed');

    $page1->assertOk()
        ->assertJsonCount(30, 'data');

    $cursor = $page1->json('meta.next_cursor');
    expect($cursor)->not->toBeNull();

    $page2 = $this->getJson('/api/v1/feed?cursor='.urlencode($cursor));

    $page2->assertOk()
        ->assertJsonCount(5, 'data');

    $page1Ids = collect($page1->json('data'))->pluck('id');
    $page2Ids = collect($page2->json('data'))->pluck('id');

    // No overlap between pages
    expect($page1Ids->intersect($page2Ids)->isEmpty())->toBeTrue();

    // Together they cover all 35 contributions (no skips)
    expect($page1Ids->merge($page2Ids)->unique()->count())->toBe(35);
});

it('excludes low-signal types from the default feed', function () {
    Contribution::factory()->create(['type' => ContributionType::Pr, 'external_ref' => 'pr:1']);
    Contribution::factory()->create(['type' => ContributionType::Star, 'external_ref' => 'star:1']);
    Contribution::factory()->create(['type' => ContributionType::Fork, 'external_ref' => 'fork:1']);
    Contribution::factory()->create(['type' => ContributionType::Reaction, 'external_ref' => 'reaction:1']);

    $types = collect($this->getJson('/api/v1/feed')->json('data'))->pluck('type');

    expect($types)->toHaveCount(1)->and($types->first())->toContain('pr');
});

it('filters by actor', function () {
    Contribution::factory()->create(['actor_login' => 'danielhe4rt', 'external_ref' => 'pr:1']);
    Contribution::factory()->create(['actor_login' => 'gvieira18', 'external_ref' => 'pr:2']);

    expect($this->getJson('/api/v1/feed?actor=danielhe4rt')->json('data'))->toHaveCount(1);
});

it('exposes external_ref, target_ref and changed_files', function () {
    Contribution::factory()->create([
        'type' => ContributionType::Pr,
        'external_ref' => 'pr:7',
        'target_ref' => null,
        'metadata' => ['title' => 'X', 'changed_files' => 12],
    ]);

    $item = $this->getJson('/api/v1/feed')->json('data.0');

    expect($item['external_ref'])->toBe('pr:7')
        ->and($item)->toHaveKey('target_ref')
        ->and($item['meta']['changed_files'])->toBe(12);
});
