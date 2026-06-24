<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\GitHubApiConnector;
use App\Github\Requests\GetRepo;
use App\Models\Contribution;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

beforeEach(function () {
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        GetRepo::class => MockResponse::make(['description' => 'docs', 'language' => 'Markdown', 'stargazers_count' => 4300, 'forks_count' => 221], 200),
    ]));
});

it('returns repo activity metrics, top contributors and github metadata', function () {
    Contribution::factory()->count(2)->sequence(fn ($s) => ['external_ref' => 'pr:'.$s->index])
        ->create(['repo' => 'he4rt/4noobs', 'type' => ContributionType::Pr, 'actor_login' => 'kjk']);
    Contribution::factory()->create(['repo' => 'he4rt/4noobs', 'type' => ContributionType::Star, 'external_ref' => 'star:1', 'actor_login' => 'fan']);
    Contribution::factory()->create(['repo' => 'he4rt/4noobs', 'type' => ContributionType::Commit, 'external_ref' => 'commit:abc', 'actor_login' => 'kjk']);

    $json = $this->getJson('/api/v1/repos/he4rt/4noobs')->assertOk()->json();

    expect($json['metrics']['prs'])->toBe(2)
        ->and($json['metrics']['stars'])->toBe(1)
        ->and($json['metrics']['activity'])->toBe(3)              // tudo menos star
        ->and($json['metrics']['contributors'])->toBe(2)         // kjk, fan
        ->and(collect($json['top_contributors'])->firstWhere('login', 'kjk')['count'])->toBe(3)
        ->and($json['github']['language'])->toBe('Markdown');
});
