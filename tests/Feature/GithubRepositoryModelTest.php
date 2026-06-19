<?php

declare(strict_types=1);

use App\Models\GithubRepository;
use Carbon\CarbonInterface;

it('scopes enabled repositories', function () {
    GithubRepository::factory()->create(['full_name' => 'he4rt/on', 'is_active' => true]);
    GithubRepository::factory()->create(['full_name' => 'he4rt/off', 'is_active' => false]);

    expect(GithubRepository::query()->enabled()->pluck('full_name')->all())
        ->toBe(['he4rt/on']);
});

it('casts last_backfilled_at', function () {
    $repo = GithubRepository::factory()->create(['last_backfilled_at' => now()]);

    expect($repo->fresh()->last_backfilled_at)->toBeInstanceOf(CarbonInterface::class);
});
