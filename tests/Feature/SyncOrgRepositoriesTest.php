<?php

declare(strict_types=1);

use App\Actions\SyncOrgRepositories;
use App\Github\GitHubApiConnector;
use App\Github\Requests\ListOrgRepositories;
use App\Models\GithubRepository;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('upserts org repositories and flags archived as inactive', function () {
    config()->set('github.org', 'he4rt');

    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        ListOrgRepositories::class => MockResponse::make([
            ['full_name' => 'he4rt/site', 'archived' => false],
            ['full_name' => 'he4rt/legacy', 'archived' => true],
        ], 200),
    ]));

    $active = app(SyncOrgRepositories::class)->execute();

    expect($active)->toBe(1)
        ->and(GithubRepository::query()->count())->toBe(2)
        ->and(GithubRepository::query()->where('full_name', 'he4rt/legacy')->value('is_active'))->toBeFalse();
});
