<?php

declare(strict_types=1);

use App\Enums\ContributionType;
use App\Github\BackfillRepository;
use App\Github\GitHubApiConnector;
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
use Carbon\Carbon;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('incremental run stops forks pagination at the since cutoff and threads since to list-issues', function () {
    // Cutoff: last_backfilled_at = 2026-06-01. execute() will compute since = 2026-05-31T00:00:00Z (subDay).
    $cutoff = Carbon::parse('2026-06-01T00:00:00Z');

    $recentFork = [
        'id' => 9001,
        'created_at' => '2026-06-10T12:00:00Z', // after cutoff → should be recorded
        'html_url' => 'https://github.com/alice/site',
        'owner' => ['login' => 'alice', 'id' => 111],
    ];

    $oldFork = [
        'id' => 9002,
        'created_at' => '2026-05-20T12:00:00Z', // before cutoff → reachedEnd fires, stops pagination
        'html_url' => 'https://github.com/bob/site',
        'owner' => ['login' => 'bob', 'id' => 222],
    ];

    $mockClient = new MockClient([
        ListPullRequests::class => MockResponse::make([], 200),
        ListIssues::class => MockResponse::make([], 200),
        ListIssueComments::class => MockResponse::make([], 200),
        ListPullRequestReviewComments::class => MockResponse::make([], 200),
        ListCommits::class => MockResponse::make([], 200),
        ListReleases::class => MockResponse::make([], 200),
        ListForks::class => MockResponse::make([$recentFork, $oldFork], 200),
        ListStargazers::class => MockResponse::make([], 200),
        ListPullRequestReviews::class => MockResponse::make([], 200),
        ListIssueReactions::class => MockResponse::make([], 200),
        ListIssueCommentReactions::class => MockResponse::make([], 200),
        ListReviewCommentReactions::class => MockResponse::make([], 200),
    ]);

    app(GitHubApiConnector::class)->withMockClient($mockClient);

    $repo = GithubRepository::factory()->create([
        'full_name' => 'he4rt/incremental-test',
        'last_backfilled_at' => $cutoff,
    ]);

    app(BackfillRepository::class)->execute($repo);

    // The recent fork (after cutoff) must be recorded
    expect(
        Contribution::query()
            ->where('type', ContributionType::Fork)
            ->where('external_ref', 'fork:9001')
            ->exists()
    )->toBeTrue();

    // The old fork (before cutoff) must NOT be recorded — reachedEnd stopped pagination
    expect(
        Contribution::query()
            ->where('type', ContributionType::Fork)
            ->where('external_ref', 'fork:9002')
            ->exists()
    )->toBeFalse();

    // ListIssues was sent with a non-null `since` query param — confirms $since is threaded
    $mockClient->assertSent(function ($request) {
        return $request instanceof ListIssues
            && isset($request->query()->all()['since'])
            && $request->query()->all()['since'] !== null;
    });
});
