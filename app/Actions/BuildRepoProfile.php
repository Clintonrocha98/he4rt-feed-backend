<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Contribution;

final class BuildRepoProfile
{
    /**
     * @return array<string, mixed>
     */
    public function execute(string $fullName): array
    {
        $base = Contribution::query()->where('repo', $fullName);

        $countOf = fn (string $type): int => (clone $base)->where('type', $type)->count();

        $breakdown = (clone $base)->selectRaw('type, count(*) as count')
            ->groupBy('type')->orderByDesc('count')->get()
            ->map(fn ($r): array => ['type' => $r->type, 'count' => (int) $r->count])->all();

        $topContributors = (clone $base)->where('actor_login', 'not like', '%[bot]')
            ->selectRaw('actor_login, max(actor_id) as aid, count(*) as c')
            ->groupBy('actor_login')->orderByDesc('c')->limit(5)->get()
            ->map(fn ($r): array => [
                'login' => $r->actor_login,
                'count' => (int) $r->c,
                'avatar_url' => $r->aid !== null ? "https://avatars.githubusercontent.com/u/{$r->aid}?v=4" : null,
            ])->all();

        return [
            'repo' => $fullName,
            'metrics' => [
                'activity' => (clone $base)->where('type', '!=', 'star')->count(),
                'contributors' => (clone $base)->distinct()->count('actor_login'),
                'prs' => $countOf('pr'),
                'issues' => $countOf('issue'),
                'commits' => $countOf('commit'),
                'stars' => $countOf('star'),
                'forks' => $countOf('fork'),
            ],
            'breakdown' => $breakdown,
            'top_contributors' => $topContributors,
        ];
    }
}
