<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\BackfillRepository;
use App\Github\GitHubApiConnector;
use App\Github\Requests\GetPullRequest;
use App\Github\Requests\ListCommits;
use App\Github\Requests\ListForks;
use App\Github\Requests\ListIssueComments;
use App\Github\Requests\ListIssues;
use App\Github\Requests\ListPullRequestReviewComments;
use App\Github\Requests\ListPullRequestReviews;
use App\Github\Requests\ListPullRequests;
use App\Github\Requests\ListReleases;
use App\Github\Requests\ListStargazers;
use App\Models\Contribution;
use App\Models\GithubRepository;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('records releases, forks and stars', function () {
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        ListPullRequests::class => MockResponse::make([], 200),
        ListIssues::class => MockResponse::make([], 200),
        ListIssueComments::class => MockResponse::make([], 200),
        ListPullRequestReviewComments::class => MockResponse::make([], 200),
        ListCommits::class => MockResponse::make([], 200),
        ListReleases::class => MockResponse::make(json_decode((string) file_get_contents(base_path('tests/Fixtures/github/releases.json')), true), 200),
        ListForks::class => MockResponse::make(json_decode((string) file_get_contents(base_path('tests/Fixtures/github/forks.json')), true), 200),
        ListStargazers::class => MockResponse::make(json_decode((string) file_get_contents(base_path('tests/Fixtures/github/stargazers.json')), true), 200),
        ListPullRequestReviews::class => MockResponse::make([], 200),
        GetPullRequest::class => MockResponse::make([], 200),
    ]));

    $repo = GithubRepository::factory()->create(['full_name' => 'he4rt/site']);
    app(BackfillRepository::class)->execute($repo);

    expect(Contribution::query()->where('type', ContributionType::Release)->where('external_ref', 'release:3001')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::Fork)->where('external_ref', 'fork:4001')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::Star)->where('external_ref', 'star:21')->exists())->toBeTrue();

    $star = Contribution::query()->where('type', ContributionType::Star)->sole();
    expect($star->occurred_at->toIso8601String())->toStartWith('2026-06-15');
});
