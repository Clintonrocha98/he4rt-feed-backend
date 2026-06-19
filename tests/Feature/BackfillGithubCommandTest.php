<?php

declare(strict_types=1);

use App\Github\GitHubApiConnector;
use App\Github\Requests\ListCommits;
use App\Github\Requests\ListForks;
use App\Github\Requests\ListIssueComments;
use App\Github\Requests\ListIssues;
use App\Github\Requests\ListPullRequestReviewComments;
use App\Github\Requests\ListPullRequests;
use App\Github\Requests\ListReleases;
use App\Github\Requests\ListStargazers;
use App\Models\Contribution;
use App\Models\GithubRepository;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function emptyGithub(): void
{
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        ListPullRequests::class => MockResponse::make([], 200),
        ListIssues::class => MockResponse::make([], 200),
        ListIssueComments::class => MockResponse::make([], 200),
        ListPullRequestReviewComments::class => MockResponse::make([], 200),
        ListCommits::class => MockResponse::make([], 200),
        ListReleases::class => MockResponse::make([], 200),
        ListForks::class => MockResponse::make([], 200),
        ListStargazers::class => MockResponse::make([], 200),
    ]));
}

it('backfills a single repo and stamps last_backfilled_at', function () {
    emptyGithub();
    $repo = GithubRepository::factory()->create(['full_name' => 'he4rt/site', 'last_backfilled_at' => null]);

    $this->artisan('github:backfill', ['repo' => 'he4rt/site'])->assertSuccessful();

    expect($repo->fresh()->last_backfilled_at)->not->toBeNull();
});

it('skips when the repo is not registered', function () {
    emptyGithub();

    $this->artisan('github:backfill', ['repo' => 'he4rt/missing'])->assertSuccessful();

    expect(Contribution::query()->count())->toBe(0);
});
