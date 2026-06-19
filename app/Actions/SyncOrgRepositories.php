<?php

declare(strict_types=1);

namespace App\Actions;

use App\Github\GitHubApiConnector;
use App\Github\Requests\ListOrgRepositories;
use App\Models\GithubRepository;

final class SyncOrgRepositories
{
    public function __construct(private readonly GitHubApiConnector $github) {}

    public function execute(): int
    {
        $org = (string) config('github.org');
        $perPage = (int) config('github.per_page', 100);
        $page = 1;

        do {
            /** @var list<array<string, mixed>> $repos */
            $repos = (array) $this->github->send(new ListOrgRepositories($org, $page, $perPage))->throw()->json();

            foreach ($repos as $repo) {
                $fullName = data_get($repo, 'full_name');

                if (! is_string($fullName)) {
                    continue;
                }

                GithubRepository::query()->updateOrCreate(
                    ['full_name' => $fullName],
                    ['is_active' => data_get($repo, 'archived') !== true],
                );
            }

            $page++;
        } while (count($repos) === $perPage);

        return GithubRepository::query()->enabled()->count();
    }
}
