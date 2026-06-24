<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Contribution;
use Illuminate\Support\Collection;

final class BuildItemDetail
{
    /**
     * @return array<string, mixed>|null
     */
    public function execute(string $repo, string $type, int $number): ?array
    {
        $item = Contribution::query()
            ->where('repo', $repo)->where('type', $type)
            ->where('external_ref', "{$type}:{$number}")
            ->first();

        if ($item === null) {
            return null;
        }

        /** @var Collection<int, Contribution> $children */
        $children = Contribution::query()
            ->where('repo', $repo)
            ->whereIn('target_ref', ["pr:{$number}", "issue:{$number}"])
            ->get();

        $reactions = $children->filter(fn (Contribution $c): bool => $c->type->value === 'reaction')
            ->groupBy(fn (Contribution $c): string => (string) data_get($c->metadata, 'content', '?'))
            ->map(fn (Collection $g, string $emoji): array => ['emoji' => $emoji, 'count' => $g->count()])
            ->values()->all();

        $participants = $children
            ->map(fn (Contribution $c): array => [
                'login' => $c->actor_login,
                'avatar_url' => $c->actor_id !== null ? "https://avatars.githubusercontent.com/u/{$c->actor_id}?v=4" : null,
            ])
            ->unique('login')->values()->all();

        $meta = $item->metadata ?? [];

        return [
            'item' => [
                'type' => $item->type->value,
                'title' => (string) ($meta['title'] ?? $meta['name'] ?? $meta['tag_name'] ?? ''),
                'state' => $meta['state'] ?? null,
                'actor' => [
                    'login' => $item->actor_login,
                    'avatar_url' => $item->actor_id !== null ? "https://avatars.githubusercontent.com/u/{$item->actor_id}?v=4" : null,
                ],
                'target_url' => $meta['url'] ?? null,
                'occurred_at' => $item->occurred_at?->toIso8601String(),
                'meta' => [
                    'additions' => $meta['additions'] ?? null,
                    'deletions' => $meta['deletions'] ?? null,
                    'changed_files' => $meta['changed_files'] ?? null,
                ],
            ],
            'reactions' => $reactions,
            'participants' => $participants,
            'counts' => [
                'comments' => $children->filter(fn (Contribution $c): bool => in_array($c->type->value, ['comment', 'review_comment'], true))->count(),
                'reviews' => $children->filter(fn (Contribution $c): bool => $c->type->value === 'review')->count(),
            ],
        ];
    }
}
