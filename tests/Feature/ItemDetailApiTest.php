<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\GitHubApiConnector;
use App\Github\Requests\GetIssue;
use App\Models\Contribution;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

beforeEach(function () {
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        GetIssue::class => MockResponse::make(['body' => '## Olá\nmarkdown'], 200),
    ]));
});

it('returns item detail with body, reactions, participants and counts', function () {
    Contribution::factory()->create(['repo' => 'he4rt/a', 'type' => ContributionType::Pr, 'external_ref' => 'pr:5',
        'metadata' => ['title' => 'Meu PR', 'state' => 'open', 'additions' => 10, 'deletions' => 2, 'changed_files' => 3, 'url' => 'https://gh/pr/5']]);
    Contribution::factory()->count(2)->sequence(fn ($s) => ['external_ref' => 'reaction:'.$s->index, 'actor_login' => 'u'.$s->index])
        ->create(['repo' => 'he4rt/a', 'type' => ContributionType::Reaction, 'target_ref' => 'pr:5', 'metadata' => ['content' => '+1']]);
    Contribution::factory()->create(['repo' => 'he4rt/a', 'type' => ContributionType::Comment, 'external_ref' => 'comment:1', 'target_ref' => 'issue:5', 'actor_login' => 'u9']);
    Contribution::factory()->create(['repo' => 'he4rt/a', 'type' => ContributionType::Review, 'external_ref' => 'review:1', 'target_ref' => 'pr:5', 'actor_login' => 'u9']);

    $json = $this->getJson('/api/v1/item?repo=he4rt/a&type=pr&ref=5')->assertOk()->json();

    expect($json['item']['title'])->toBe('Meu PR')
        ->and($json['item']['meta']['changed_files'])->toBe(3)
        ->and($json['body'])->toContain('markdown')
        ->and(collect($json['reactions'])->firstWhere('emoji', '+1')['count'])->toBe(2)
        ->and($json['counts']['comments'])->toBe(1)
        ->and($json['counts']['reviews'])->toBe(1)
        ->and(collect($json['participants'])->pluck('login'))->toContain('u0', 'u9');
});

it('returns 404 for a missing item', function () {
    $this->getJson('/api/v1/item?repo=he4rt/a&type=pr&ref=999')->assertNotFound();
});
