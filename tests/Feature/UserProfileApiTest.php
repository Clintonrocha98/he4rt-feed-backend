<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\GitHubApiConnector;
use App\Github\Requests\GetUser;
use App\Models\Contribution;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

beforeEach(function () {
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        GetUser::class => MockResponse::make(['name' => 'Daniel', 'followers' => 10], 200),
    ]));
});

it('returns internal metrics, breakdown, rank and github metadata', function () {
    Contribution::factory()->count(3)->sequence(fn ($s) => ['external_ref' => 'pr:'.$s->index])
        ->create(['actor_login' => 'daniel', 'type' => ContributionType::Pr, 'repo' => 'he4rt/a',
            'metadata' => ['title' => 'x', 'additions' => 100, 'deletions' => 10]]);
    Contribution::factory()->create(['actor_login' => 'daniel', 'type' => ContributionType::Issue, 'repo' => 'he4rt/b', 'external_ref' => 'issue:1']);
    Contribution::factory()->create(['actor_login' => 'someoneelse', 'type' => ContributionType::Pr, 'external_ref' => 'pr:99']);
    Contribution::factory()->create(['actor_login' => 'coderabbitai[bot]', 'type' => ContributionType::Pr, 'external_ref' => 'pr:98']);

    $json = $this->getJson('/api/v1/users/daniel')->assertOk()->json();

    expect($json['metrics']['total'])->toBe(4)
        ->and($json['metrics']['prs'])->toBe(3)
        ->and($json['metrics']['repos'])->toBe(2)
        ->and($json['metrics']['additions'])->toBe(300)
        ->and($json['rank'])->toBe(1)                       // daniel(4) > someoneelse(1); bot excluído
        ->and(collect($json['breakdown'])->firstWhere('type', 'pr')['count'])->toBe(3)
        ->and($json['github']['name'])->toBe('Daniel');
});
