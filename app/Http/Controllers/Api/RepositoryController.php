<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Resources\RepositoryResource;
use App\Models\GithubRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class RepositoryController
{
    public function __invoke(): AnonymousResourceCollection
    {
        return RepositoryResource::collection(
            GithubRepository::query()->enabled()->orderBy('full_name')->get(),
        );
    }
}
