<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class FeedController
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $types = array_filter(explode(',', (string) $request->query('types', '')));
        $repo = $request->query('repo');
        $search = $request->query('q');

        $contributions = Contribution::query()
            ->when($types !== [], fn ($query) => $query->whereIn('type', $types))
            ->when(is_string($repo) && $repo !== '', fn ($query) => $query->where('repo', $repo))
            ->when(is_string($search) && $search !== '', fn ($query) => $query->where('metadata->title', 'like', '%'.$search.'%'))
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->cursorPaginate(30)
            ->withQueryString();

        return ContributionResource::collection($contributions);
    }
}
