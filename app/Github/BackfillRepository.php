<?php

declare(strict_types=1);

namespace App\Github;

use App\Actions\RecordContribution;
use App\DTOs\NewContributionDTO;
use App\Enums\ContributionType;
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
use App\Models\GithubRepository;
use Illuminate\Support\Str;
use Saloon\Http\Request;

final class BackfillRepository
{
    private const int PER_PAGE = 100;

    public function __construct(
        private readonly GitHubApiConnector $github,
        private readonly RecordContribution $recorder,
    ) {}

    /**
     * Incremental por padrão: com last_backfilled_at, busca só o que mudou desde
     * (last_backfilled_at − 1 dia). Sem ele (ou com $full), varre o histórico inteiro.
     *
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    public function execute(GithubRepository $repository, ?callable $onProgress = null, bool $full = false): void
    {
        $repo = $repository->full_name;

        $since = $full || $repository->last_backfilled_at === null
            ? null
            : $repository->last_backfilled_at->subDay()->utc()->format('Y-m-d\TH:i:s\Z');

        $this->backfillPullRequests($repo, $since, $onProgress);
        $this->backfillIssues($repo, $since, $onProgress);
        $this->backfillIssueComments($repo, $since, $onProgress);
        $this->backfillReviewComments($repo, $since, $onProgress);
        $this->backfillCommits($repo, $since, $onProgress);
        $this->backfillReleases($repo, $since, $onProgress);
        $this->backfillForks($repo, $since, $onProgress);

        // Known MVP limitation: stargazers (oldest-first, no reliable cutoff) and reactions
        // on items older than the incremental window are always full-scanned — deliberate
        // at he4rt's volume. Revisit when repo grows large.
        $this->backfillStargazers($repo, $onProgress);
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillPullRequests(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListPullRequests($repo, $page, self::PER_PAGE),
            function (array $pr) use ($repo, $onProgress): void {
                $number = $this->intFrom($pr, 'number');

                if ($number === null) {
                    return;
                }

                /** @var array<string, mixed> $prSize */
                $prSize = (array) $this->github->send(new GetPullRequest($repo, $number))->throw()->json();
                $login = $this->actorLogin($pr);

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Pr,
                    externalRef: ContributionType::Pr->ref($number),
                    actorLogin: $login,
                    actorId: $this->actorId($pr),
                    occurredAt: $this->stringFrom($pr, 'created_at'),
                    targetRef: null,
                    metadata: [
                        'title' => data_get($pr, 'title'),
                        'state' => data_get($pr, 'state'),
                        'merged' => data_get($pr, 'merged_at') !== null,
                        'url' => data_get($pr, 'html_url'),
                        'additions' => $this->intFrom($prSize, 'additions') ?? 0,
                        'deletions' => $this->intFrom($prSize, 'deletions') ?? 0,
                        'changed_files' => $this->intFrom($prSize, 'changed_files') ?? 0,
                        'is_bot' => $this->isBot($login),
                    ],
                ), $onProgress);

                $this->backfillReviews($repo, $number, $onProgress);

                $this->backfillReactions(
                    $repo,
                    ContributionType::Pr->ref($number),
                    fn (int $page): Request => new ListIssueReactions($repo, $number, $page, self::PER_PAGE),
                    $onProgress,
                );
            },
            reachedEnd: $since === null
                ? null
                : function (array $pr) use ($since): bool {
                    $updatedAt = $this->stringFrom($pr, 'updated_at');

                    return $updatedAt !== '' && $updatedAt < $since;
                },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillReviews(string $repo, int $number, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListPullRequestReviews($repo, $number, $page, self::PER_PAGE),
            function (array $review) use ($repo, $number, $onProgress): void {
                $submittedAt = $this->stringFrom($review, 'submitted_at');

                if ($submittedAt === '') {
                    return; // reviews PENDING não são contribuição
                }

                $login = $this->actorLogin($review);

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Review,
                    externalRef: ContributionType::Review->ref($this->stringFrom($review, 'id')),
                    actorLogin: $login,
                    actorId: $this->actorId($review),
                    occurredAt: $submittedAt,
                    targetRef: ContributionType::Pr->ref($number),
                    metadata: ['state' => data_get($review, 'state'), 'is_bot' => $this->isBot($login)],
                ), $onProgress);
            },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillIssues(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListIssues($repo, $page, self::PER_PAGE, $since),
            function (array $issue) use ($repo, $onProgress): void {
                if (isset($issue['pull_request'])) {
                    return; // o endpoint de issues também devolve PRs; já entram via backfillPullRequests
                }

                $issueNumber = $this->intFrom($issue, 'number') ?? 0;
                $login = $this->actorLogin($issue);

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Issue,
                    externalRef: ContributionType::Issue->ref($issueNumber),
                    actorLogin: $login,
                    actorId: $this->actorId($issue),
                    occurredAt: $this->stringFrom($issue, 'created_at'),
                    targetRef: null,
                    metadata: [
                        'title' => data_get($issue, 'title'),
                        'state' => data_get($issue, 'state'),
                        'url' => data_get($issue, 'html_url'),
                        'is_bot' => $this->isBot($login),
                    ],
                ), $onProgress);

                $this->backfillReactions(
                    $repo,
                    ContributionType::Issue->ref($issueNumber),
                    fn (int $page): Request => new ListIssueReactions($repo, $issueNumber, $page, self::PER_PAGE),
                    $onProgress,
                );
            },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillIssueComments(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListIssueComments($repo, $page, self::PER_PAGE, $since),
            function (array $comment) use ($repo, $onProgress): void {
                $commentId = $this->intFrom($comment, 'id') ?? 0;
                $login = $this->actorLogin($comment);

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Comment,
                    externalRef: ContributionType::Comment->ref($this->stringFrom($comment, 'id')),
                    actorLogin: $login,
                    actorId: $this->actorId($comment),
                    occurredAt: $this->stringFrom($comment, 'created_at'),
                    targetRef: $this->targetRefFromUrl($this->stringFrom($comment, 'issue_url'), ContributionType::Issue),
                    metadata: ['url' => data_get($comment, 'html_url'), 'kind' => 'issue', 'is_bot' => $this->isBot($login)],
                ), $onProgress);

                $this->backfillReactions(
                    $repo,
                    ContributionType::Comment->ref($commentId),
                    fn (int $page): Request => new ListIssueCommentReactions($repo, $commentId, $page, self::PER_PAGE),
                    $onProgress,
                );
            },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillReviewComments(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListPullRequestReviewComments($repo, $page, self::PER_PAGE, $since),
            function (array $comment) use ($repo, $onProgress): void {
                $commentId = $this->intFrom($comment, 'id') ?? 0;
                $login = $this->actorLogin($comment);

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::ReviewComment,
                    externalRef: ContributionType::ReviewComment->ref($this->stringFrom($comment, 'id')),
                    actorLogin: $login,
                    actorId: $this->actorId($comment),
                    occurredAt: $this->stringFrom($comment, 'created_at'),
                    targetRef: $this->targetRefFromUrl($this->stringFrom($comment, 'pull_request_url'), ContributionType::Pr),
                    metadata: ['url' => data_get($comment, 'html_url'), 'kind' => 'pr', 'is_bot' => $this->isBot($login)],
                ), $onProgress);

                $this->backfillReactions(
                    $repo,
                    ContributionType::ReviewComment->ref($commentId),
                    fn (int $page): Request => new ListReviewCommentReactions($repo, $commentId, $page, self::PER_PAGE),
                    $onProgress,
                );
            },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillCommits(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListCommits($repo, $page, self::PER_PAGE, $since),
            function (array $commit) use ($repo, $onProgress): void {
                $login = $this->stringFrom($commit, 'author.login')
                    ?: $this->stringFrom($commit, 'commit.author.name', 'ghost');

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Commit,
                    externalRef: ContributionType::Commit->ref($this->stringFrom($commit, 'sha')),
                    actorLogin: $login,
                    actorId: $this->intFrom($commit, 'author.id'),
                    occurredAt: $this->stringFrom($commit, 'commit.author.date'),
                    targetRef: null,
                    metadata: ['url' => data_get($commit, 'html_url'), 'is_bot' => $this->isBot($login)],
                ), $onProgress);
            },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillReleases(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListReleases($repo, $page, self::PER_PAGE),
            function (array $release) use ($repo, $onProgress): void {
                $login = $this->stringFrom($release, 'author.login', 'ghost');

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Release,
                    externalRef: ContributionType::Release->ref($this->stringFrom($release, 'id')),
                    actorLogin: $login,
                    actorId: $this->intFrom($release, 'author.id'),
                    occurredAt: $this->stringFrom($release, 'published_at') ?: $this->stringFrom($release, 'created_at'),
                    targetRef: null,
                    metadata: [
                        'tag_name' => data_get($release, 'tag_name'),
                        'name' => data_get($release, 'name'),
                        'prerelease' => (bool) data_get($release, 'prerelease'),
                        'url' => data_get($release, 'html_url'),
                        'is_bot' => $this->isBot($login),
                    ],
                ), $onProgress);
            },
            reachedEnd: $since === null
                ? null
                : function (array $release) use ($since): bool {
                    // /releases returns newest-first; stop once we cross the cutoff date
                    $date = $this->stringFrom($release, 'published_at') ?: $this->stringFrom($release, 'created_at');

                    return $date !== '' && $date < $since;
                },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillForks(string $repo, ?string $since, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListForks($repo, $page, self::PER_PAGE),
            function (array $fork) use ($repo, $onProgress): void {
                $login = $this->stringFrom($fork, 'owner.login', 'ghost');

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Fork,
                    externalRef: ContributionType::Fork->ref($this->stringFrom($fork, 'id')),
                    actorLogin: $login,
                    actorId: $this->intFrom($fork, 'owner.id'),
                    occurredAt: $this->stringFrom($fork, 'created_at'),
                    targetRef: null,
                    metadata: ['url' => data_get($fork, 'html_url'), 'is_bot' => $this->isBot($login)],
                ), $onProgress);
            },
            reachedEnd: $since === null
                ? null
                : function (array $fork) use ($since): bool {
                    // /forks?sort=newest returns newest-first; stop once we cross the cutoff date
                    $createdAt = $this->stringFrom($fork, 'created_at');

                    return $createdAt !== '' && $createdAt < $since;
                },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillStargazers(string $repo, ?callable $onProgress): void
    {
        $this->paginate(
            fn (int $page): Request => new ListStargazers($repo, $page, self::PER_PAGE),
            function (array $star) use ($repo, $onProgress): void {
                $login = $this->stringFrom($star, 'user.login', 'ghost');

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Star,
                    externalRef: ContributionType::Star->ref($this->stringFrom($star, 'user.id')),
                    actorLogin: $login,
                    actorId: $this->intFrom($star, 'user.id'),
                    occurredAt: $this->stringFrom($star, 'starred_at'),
                    targetRef: null,
                    metadata: ['is_bot' => $this->isBot($login)],
                ), $onProgress);
            },
        );
    }

    /**
     * Reações são consultadas por item (não há endpoint global). targetRef aponta para
     * o item pai; cada reação é uma Contribution própria.
     *
     * @param  callable(int): Request  $requestFor
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function backfillReactions(string $repo, string $targetRef, callable $requestFor, ?callable $onProgress): void
    {
        $this->paginate(
            $requestFor,
            function (array $reaction) use ($repo, $targetRef, $onProgress): void {
                $login = $this->actorLogin($reaction);

                $this->record(new NewContributionDTO(
                    repo: $repo,
                    type: ContributionType::Reaction,
                    externalRef: ContributionType::Reaction->ref($this->stringFrom($reaction, 'id')),
                    actorLogin: $login,
                    actorId: $this->actorId($reaction),
                    occurredAt: $this->stringFrom($reaction, 'created_at'),
                    targetRef: $targetRef,
                    metadata: ['content' => data_get($reaction, 'content'), 'is_bot' => $this->isBot($login)],
                ), $onProgress);
            },
        );
    }

    /**
     * @param  (callable(NewContributionDTO, bool): void)|null  $onProgress
     */
    private function record(NewContributionDTO $contribution, ?callable $onProgress): void
    {
        $recorded = $this->recorder->execute($contribution);

        if ($onProgress !== null) {
            $onProgress($contribution, $recorded->wasRecentlyCreated);
        }
    }

    /**
     * @param  callable(int): Request  $requestFor
     * @param  callable(array<string, mixed>): void  $onEach
     * @param  (callable(array<string, mixed>): bool)|null  $reachedEnd
     */
    private function paginate(callable $requestFor, callable $onEach, ?callable $reachedEnd = null): void
    {
        $page = 1;

        do {
            /** @var list<array<string, mixed>> $items */
            $items = (array) $this->github->send($requestFor($page))->throw()->json();

            foreach ($items as $item) {
                if ($reachedEnd !== null && $reachedEnd($item)) {
                    return;
                }

                $onEach($item);
            }

            $page++;
        } while (count($items) === self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function stringFrom(array $data, string $key, string $default = ''): string
    {
        $value = data_get($data, $key);

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function intFrom(array $data, string $key): ?int
    {
        $value = data_get($data, $key);

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function actorLogin(array $payload): string
    {
        return $this->stringFrom($payload, 'user.login', 'ghost');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function actorId(array $payload): ?int
    {
        return $this->intFrom($payload, 'user.id');
    }

    private function targetRefFromUrl(string $url, ContributionType $kind): ?string
    {
        $number = Str::match('~/(\d+)$~', $url);

        return $number === '' ? null : $kind->ref($number);
    }

    private function isBot(string $login): bool
    {
        return Str::endsWith($login, '[bot]');
    }
}
