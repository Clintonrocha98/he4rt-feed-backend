<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\BackfillRepository;
use App\Github\GitHubApiConnector;
use App\Github\Requests\GetPullRequest;
use App\Github\Requests\ListCommits;
use App\Github\Requests\ListForks;
use App\Github\Requests\ListIssueComments;
use App\Github\Requests\ListIssueReactions;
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

it('records reactions targeting a pull request', function () {
    $f = fn (string $n) => json_decode((string) file_get_contents(base_path("tests/Fixtures/github/{$n}.json")), true);

    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        ListPullRequests::class => MockResponse::make($f('pulls'), 200),
        GetPullRequest::class => MockResponse::make($f('pull'), 200),
        ListPullRequestReviews::class => MockResponse::make([], 200),
        ListIssueReactions::class => MockResponse::make($f('reactions'), 200),
        ListIssues::class => MockResponse::make([], 200),
        ListIssueComments::class => MockResponse::make([], 200),
        ListPullRequestReviewComments::class => MockResponse::make([], 200),
        ListCommits::class => MockResponse::make([], 200),
        ListReleases::class => MockResponse::make([], 200),
        ListForks::class => MockResponse::make([], 200),
        ListStargazers::class => MockResponse::make([], 200),
    ]));

    $repo = GithubRepository::factory()->create(['full_name' => 'he4rt/site']);
    app(BackfillRepository::class)->execute($repo);

    $reaction = Contribution::query()->where('type', ContributionType::Reaction)->sole();
    expect($reaction->external_ref)->toBe('reaction:9981')
        ->and($reaction->target_ref)->toBe('pr:142')
        ->and($reaction->metadata['content'])->toBe('hooray');
});
