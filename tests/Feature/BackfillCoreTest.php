<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\BackfillRepository;
use App\Github\GitHubApiConnector;
use App\Github\Requests\GetPullRequest;
use App\Github\Requests\ListCommits;
use App\Github\Requests\ListForks;
use App\Github\Requests\ListIssueCommentReactions;
use App\Github\Requests\ListIssueComments;
use App\Github\Requests\ListIssueReactions;
use App\Github\Requests\ListIssues;
use App\Github\Requests\ListPullRequestReviewComments;
use App\Github\Requests\ListPullRequestReviews;
use App\Github\Requests\ListPullRequests;
use App\Github\Requests\ListReleases;
use App\Github\Requests\ListReviewCommentReactions;
use App\Github\Requests\ListStargazers;
use App\Models\Contribution;
use App\Models\GithubRepository;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

function githubFixture(string $name): array
{
    return json_decode((string) file_get_contents(base_path("tests/Fixtures/github/{$name}.json")), true);
}

function mockGithub(array $extra = []): void
{
    app(GitHubApiConnector::class)->withMockClient(new MockClient(array_merge([
        ListPullRequests::class => MockResponse::make(githubFixture('pulls'), 200),
        GetPullRequest::class => MockResponse::make(githubFixture('pull'), 200),
        ListPullRequestReviews::class => MockResponse::make(githubFixture('reviews'), 200),
        ListIssueReactions::class => MockResponse::make([], 200),
        ListIssues::class => MockResponse::make(githubFixture('issues'), 200),
        ListIssueCommentReactions::class => MockResponse::make([], 200),
        ListReviewCommentReactions::class => MockResponse::make([], 200),
        ListIssueComments::class => MockResponse::make(githubFixture('issue_comments'), 200),
        ListPullRequestReviewComments::class => MockResponse::make(githubFixture('review_comments'), 200),
        ListCommits::class => MockResponse::make(githubFixture('commits'), 200),
        ListReleases::class => MockResponse::make([], 200),
        ListForks::class => MockResponse::make([], 200),
        ListStargazers::class => MockResponse::make([], 200),
    ], $extra)));
}

it('records the ported contribution types from a full backfill', function () {
    mockGithub();
    $repo = GithubRepository::factory()->create(['full_name' => 'he4rt/site']);

    app(BackfillRepository::class)->execute($repo);

    expect(Contribution::query()->where('type', ContributionType::Pr)->where('external_ref', 'pr:142')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::Review)->where('target_ref', 'pr:142')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::Issue)->where('external_ref', 'issue:88')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::Comment)->where('target_ref', 'issue:88')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::ReviewComment)->where('target_ref', 'pr:142')->exists())->toBeTrue()
        ->and(Contribution::query()->where('type', ContributionType::Commit)->where('external_ref', 'commit:a1b2c3d4e5')->exists())->toBeTrue();
});

it('stores PR size metadata from the detail endpoint', function () {
    mockGithub();
    $repo = GithubRepository::factory()->create(['full_name' => 'he4rt/site']);

    app(BackfillRepository::class)->execute($repo);

    $pr = Contribution::query()->where('external_ref', 'pr:142')->sole();
    expect($pr->metadata['additions'])->toBe(128)
        ->and($pr->metadata['merged'])->toBeTrue();
});
