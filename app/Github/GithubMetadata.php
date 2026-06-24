<?php

declare(strict_types=1);

namespace App\Github;

use App\Github\Requests\GetIssue;
use App\Github\Requests\GetRelease;
use App\Github\Requests\GetRepo;
use App\Github\Requests\GetUser;
use Illuminate\Support\Facades\Cache;
use Saloon\Http\Request;
use Throwable;

final class GithubMetadata
{
    public function __construct(private readonly GitHubApiConnector $github) {}

    /**
     * @return array{name: ?string, bio: ?string, avatar_url: ?string, followers: ?int, location: ?string}|null
     */
    public function user(string $login): ?array
    {
        return $this->remember("gh:user:{$login}", new GetUser($login), fn (array $d): array => [
            'name' => $d['name'] ?? null,
            'bio' => $d['bio'] ?? null,
            'avatar_url' => $d['avatar_url'] ?? null,
            'followers' => isset($d['followers']) ? (int) $d['followers'] : null,
            'location' => $d['location'] ?? null,
        ]);
    }

    /**
     * @return array{description: ?string, language: ?string, stars: ?int, forks: ?int}|null
     */
    public function repo(string $fullName): ?array
    {
        return $this->remember("gh:repo:{$fullName}", new GetRepo($fullName), fn (array $d): array => [
            'description' => $d['description'] ?? null,
            'language' => $d['language'] ?? null,
            'stars' => isset($d['stargazers_count']) ? (int) $d['stargazers_count'] : null,
            'forks' => isset($d['forks_count']) ? (int) $d['forks_count'] : null,
        ]);
    }

    public function body(string $repo, string $type, int $number): ?string
    {
        $request = match ($type) {
            'pr', 'issue' => new GetIssue($repo, $number),   // /issues/{n} traz o body de PR e issue
            'release' => new GetRelease($repo, $number),     // release usa o id, não um número de issue
            default => null,
        };

        if ($request === null) {
            return null;
        }

        return $this->remember("gh:body:{$repo}:{$type}:{$number}", $request,
            fn (array $d): ?string => $d['body'] ?? null);
    }

    /**
     * @template T
     *
     * @param  callable(array<string, mixed>): T  $map
     * @return T|null
     */
    private function remember(string $key, Request $request, callable $map): mixed
    {
        return Cache::remember($key, (int) config('github.metadata_ttl'), function () use ($request, $map) {
            try {
                /** @var array<string, mixed> $data */
                $data = (array) $this->github->send($request)->throw()->json();

                return $map($data);
            } catch (Throwable $e) {
                report($e);

                return null;
            }
        });
    }
}
