<?php

declare(strict_types=1);

use App\Github\GitHubApiConnector;
use App\Github\GithubMetadata;
use App\Github\Requests\GetUser;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('fetches and caches github user metadata', function () {
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        GetUser::class => MockResponse::make([
            'name' => 'Daniel Reis', 'bio' => 'He4rt 💜', 'avatar_url' => 'https://x/a.png',
            'followers' => 1200, 'location' => 'Brasil',
        ], 200),
    ]));

    $first = app(GithubMetadata::class)->user('danielhe4rt');

    expect($first['name'])->toBe('Daniel Reis')->and($first['followers'])->toBe(1200);

    // segunda chamada vem do cache (sem nova request)
    app(GitHubApiConnector::class)->getMockClient()->assertSentCount(1);
    app(GithubMetadata::class)->user('danielhe4rt');
    app(GitHubApiConnector::class)->getMockClient()->assertSentCount(1);
});

it('returns null when github fails', function () {
    app(GitHubApiConnector::class)->withMockClient(new MockClient([
        GetUser::class => MockResponse::make([], 500),
    ]));

    expect(app(GithubMetadata::class)->user('ghost'))->toBeNull();
});
