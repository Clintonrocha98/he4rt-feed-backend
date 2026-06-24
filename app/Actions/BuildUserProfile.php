<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Contribution;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BuildUserProfile
{
    /**
     * @return array<string, mixed>
     */
    public function execute(string $login): array
    {
        $base = Contribution::query()->where('actor_login', $login);

        $total = (clone $base)->count();
        $prs = (clone $base)->where('type', 'pr')->get();
        $additions = (int) $prs->sum(fn (Contribution $c): int => (int) data_get($c->metadata, 'additions', 0));
        $deletions = (int) $prs->sum(fn (Contribution $c): int => (int) data_get($c->metadata, 'deletions', 0));

        $breakdown = (clone $base)->selectRaw('type, count(*) as count')
            ->groupBy('type')->orderByDesc('count')->get()
            ->map(fn ($r): array => ['type' => $r->type, 'count' => (int) $r->count])->all();

        $repos = (clone $base)->selectRaw('repo, count(*) as count')
            ->groupBy('repo')->orderByDesc('count')->get()
            ->map(fn ($r): array => ['repo' => $r->repo, 'count' => (int) $r->count])->all();

        $heatmap = (clone $base)->where('occurred_at', '>=', now()->subYear())
            ->selectRaw('date(occurred_at) as d, count(*) as c')
            ->groupBy('d')->pluck('c', 'd')
            ->map(fn ($c): int => (int) $c)->all();

        $humans = Contribution::query()->where('actor_login', 'not like', '%[bot]')
            ->selectRaw('actor_login, max(actor_id) as aid, count(*) as c')
            ->groupBy('actor_login');

        $rank = DB::query()->fromSub($humans, 't')->where('c', '>', $total)->count() + 1;

        $leaderboard = (clone $humans)->orderByDesc('c')->limit(5)->get()
            ->map(fn ($r): array => [
                'login' => $r->actor_login,
                'count' => (int) $r->c,
                'avatar_url' => $r->aid !== null ? "https://avatars.githubusercontent.com/u/{$r->aid}?v=4" : null,
            ])->all();

        $firstAt = (clone $base)->min('occurred_at');
        $lastAt = (clone $base)->max('occurred_at');

        return [
            'actor' => [
                'login' => $login,
                'avatar_url' => $this->avatarFor($login),
            ],
            'metrics' => [
                'total' => $total,
                'prs' => $prs->count(),
                'repos' => count($repos),
                'additions' => $additions,
                'deletions' => $deletions,
                'first_at' => $firstAt !== null ? Carbon::parse($firstAt)->toIso8601String() : null,
                'last_at' => $lastAt !== null ? Carbon::parse($lastAt)->toIso8601String() : null,
            ],
            'breakdown' => $breakdown,
            'repos' => $repos,
            'heatmap' => $heatmap,
            'rank' => $rank,
            'leaderboard' => $leaderboard,
        ];
    }

    private function avatarFor(string $login): ?string
    {
        $id = Contribution::query()->where('actor_login', $login)->value('actor_id');

        return $id !== null ? "https://avatars.githubusercontent.com/u/{$id}?v=4" : null;
    }
}
