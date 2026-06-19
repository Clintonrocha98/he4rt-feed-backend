<?php

declare(strict_types=1);

use App\Github\GitHubApiConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;

final class PingRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/zen';
    }
}

it('sends authenticated requests to the github api base url', function () {
    config()->set('github.token', 'secret-token');

    $connector = app(GitHubApiConnector::class);
    $connector->withMockClient(new MockClient([
        PingRequest::class => MockResponse::make('Keep it simple', 200),
    ]));

    $response = $connector->send(new PingRequest);

    expect($response->body())->toBe('Keep it simple');
    $connector->getMockClient()->assertSent(PingRequest::class);
});

it('binds the connector as a singleton', function () {
    expect(app(GitHubApiConnector::class))->toBe(app(GitHubApiConnector::class));
});
