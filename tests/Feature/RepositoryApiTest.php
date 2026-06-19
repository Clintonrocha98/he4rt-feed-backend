<?php

declare(strict_types=1);

use App\Models\GithubRepository;

it('lists only active repositories ordered by name', function () {
    GithubRepository::factory()->create(['full_name' => 'he4rt/zeta', 'is_active' => true]);
    GithubRepository::factory()->create(['full_name' => 'he4rt/alpha', 'is_active' => true]);
    GithubRepository::factory()->create(['full_name' => 'he4rt/old', 'is_active' => false]);

    $response = $this->getJson('/api/v1/repositories');

    $response->assertOk()->assertJsonCount(2, 'data');
    expect($response->json('data.0.full_name'))->toBe('he4rt/alpha')
        ->and($response->json('data.0.url'))->toBe('https://github.com/he4rt/alpha');
});
