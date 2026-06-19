<?php

declare(strict_types=1);

use App\Actions\RecordContribution;
use App\DTOs\NewContributionDTO;
use App\Enums\ContributionType;
use App\Models\Contribution;

function prDto(array $overrides = []): NewContributionDTO
{
    return new NewContributionDTO(
        repo: $overrides['repo'] ?? 'he4rt/site',
        type: $overrides['type'] ?? ContributionType::Pr,
        externalRef: $overrides['externalRef'] ?? 'pr:1',
        actorLogin: $overrides['actorLogin'] ?? 'maria',
        actorId: $overrides['actorId'] ?? 42,
        occurredAt: $overrides['occurredAt'] ?? '2026-06-19T12:00:00Z',
        targetRef: $overrides['targetRef'] ?? null,
        metadata: $overrides['metadata'] ?? ['title' => 'A'],
    );
}

it('creates a contribution', function () {
    $recorded = app(RecordContribution::class)->execute(prDto());

    expect($recorded->wasRecentlyCreated)->toBeTrue()
        ->and(Contribution::query()->count())->toBe(1);
});

it('is idempotent on the unique key and updates mutable fields', function () {
    $action = app(RecordContribution::class);
    $action->execute(prDto(['metadata' => ['title' => 'old']]));
    $second = $action->execute(prDto(['metadata' => ['title' => 'new']]));

    expect(Contribution::query()->count())->toBe(1)
        ->and($second->wasRecentlyCreated)->toBeFalse()
        ->and($second->metadata)->toBe(['title' => 'new']);
});
