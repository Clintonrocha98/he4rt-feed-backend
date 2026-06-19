<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Models\Contribution;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;

it('persists a contribution with casts applied', function () {
    $c = Contribution::factory()->create([
        'type' => ContributionType::Pr,
        'metadata' => ['title' => 'Fix login'],
    ]);

    $fresh = $c->fresh();

    expect($fresh->type)->toBe(ContributionType::Pr)
        ->and($fresh->metadata)->toBe(['title' => 'Fix login'])
        ->and($fresh->occurred_at)->toBeInstanceOf(CarbonInterface::class)
        ->and($fresh->getKey())->toBeString();
});

it('enforces uniqueness on (repo, type, external_ref)', function () {
    Contribution::factory()->create([
        'repo' => 'he4rt/site', 'type' => ContributionType::Pr, 'external_ref' => 'pr:1',
    ]);

    Contribution::factory()->create([
        'repo' => 'he4rt/site', 'type' => ContributionType::Pr, 'external_ref' => 'pr:1',
    ]);
})->throws(QueryException::class);
