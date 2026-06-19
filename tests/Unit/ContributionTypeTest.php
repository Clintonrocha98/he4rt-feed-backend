<?php

declare(strict_types=1);

use App\Enums\ContributionType;

it('builds a namespaced ref from the case value', function () {
    expect(ContributionType::Pr->ref(142))->toBe('pr:142')
        ->and(ContributionType::Reaction->ref('9981'))->toBe('reaction:9981')
        ->and(ContributionType::ReviewComment->ref(7))->toBe('review_comment:7');
});

it('covers every contribution type we ingest', function () {
    expect(ContributionType::cases())->toHaveCount(10);
});
