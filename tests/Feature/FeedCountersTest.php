<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Models\Contribution;

it('aggregates reaction and comment counts onto pr/issue feed items', function () {
    Contribution::factory()->create(['repo' => 'he4rt/a', 'type' => ContributionType::Pr, 'external_ref' => 'pr:5', 'target_ref' => null]);
    // filhos do PR #5
    Contribution::factory()->count(3)->sequence(fn ($s) => ['external_ref' => 'reaction:'.$s->index])
        ->create(['repo' => 'he4rt/a', 'type' => ContributionType::Reaction, 'target_ref' => 'pr:5']);
    Contribution::factory()->count(2)->sequence(fn ($s) => ['external_ref' => 'comment:'.$s->index])
        ->create(['repo' => 'he4rt/a', 'type' => ContributionType::Comment, 'target_ref' => 'issue:5']); // comentário de PR usa issue:n
    Contribution::factory()->create(['repo' => 'he4rt/a', 'type' => ContributionType::ReviewComment, 'external_ref' => 'review_comment:9', 'target_ref' => 'pr:5']);

    $meta = collect($this->getJson('/api/v1/feed')->json('data'))->firstWhere('external_ref', 'pr:5')['meta'];

    expect($meta['reactions_count'])->toBe(3)
        ->and($meta['comments_count'])->toBe(3); // 2 comments + 1 review_comment
});
