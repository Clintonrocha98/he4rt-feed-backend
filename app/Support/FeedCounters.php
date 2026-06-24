<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Contribution;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class FeedCounters
{
    /**
     * @param  Collection<int, Contribution>  $items
     * @return array<string, array{reactions: int, comments: int}>
     */
    public function for(Collection $items): array
    {
        $parents = $items->filter(fn (Contribution $c): bool => in_array($c->type->value, ['pr', 'issue'], true));

        if ($parents->isEmpty()) {
            return [];
        }

        $repos = $parents->pluck('repo')->unique()->values();
        $numbers = $parents->map(fn (Contribution $c): string => Str::afterLast($c->external_ref, ':'))->unique();
        $refs = $numbers->flatMap(fn (string $n): array => ["pr:{$n}", "issue:{$n}"])->unique()->values();

        $rows = Contribution::query()
            ->whereIn('repo', $repos)
            ->whereIn('target_ref', $refs)
            ->whereIn('type', ['reaction', 'comment', 'review_comment'])
            ->selectRaw('repo, target_ref, type, count(*) as c')
            ->groupBy('repo', 'target_ref', 'type')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $number = Str::afterLast((string) $row->target_ref, ':');
            $key = $row->repo.'#'.$number;
            $counts[$key] ??= ['reactions' => 0, 'comments' => 0];
            $typeValue = $row->type instanceof \BackedEnum ? $row->type->value : (string) $row->type;
            $bucket = $typeValue === 'reaction' ? 'reactions' : 'comments';
            $counts[$key][$bucket] += (int) $row->c;
        }

        return $counts;
    }
}
