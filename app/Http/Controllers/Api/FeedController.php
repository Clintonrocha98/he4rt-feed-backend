<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Support\FeedCounters;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

final class FeedController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $feedTypes = ['pr', 'issue', 'release', 'commit', 'review', 'comment', 'review_comment'];

        $types = array_filter(explode(',', (string) $request->query('types', '')));
        $repo = $request->query('repo');
        $actor = $request->query('actor');
        $search = $request->query('q');

        $contributions = Contribution::query()
            ->whereIn('type', $types !== [] ? $types : $feedTypes)
            ->when(is_string($repo) && $repo !== '', fn ($q) => $q->where('repo', $repo))
            ->when(is_string($actor) && $actor !== '', fn ($q) => $q->where('actor_login', $actor))
            ->when(is_string($search) && $search !== '', fn ($q) => $q->where('metadata->title', 'like', '%'.$search.'%'))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->cursorPaginate(30)
            ->withQueryString();

        $counts = app(FeedCounters::class)->for(collect($contributions->items()));

        $contributions->getCollection()->each(function (Contribution $c) use ($counts): void {
            $key = $c->repo.'#'.Str::afterLast($c->external_ref, ':');
            $c->reactions_count = $counts[$key]['reactions'] ?? 0;
            $c->comments_count = $counts[$key]['comments'] ?? 0;
        });

        return ContributionResource::collection($contributions);
    }
}
