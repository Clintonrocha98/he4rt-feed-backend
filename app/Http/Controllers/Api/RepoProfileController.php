<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\BuildRepoProfile;
use App\Github\GithubMetadata;
use Illuminate\Http\JsonResponse;

final class RepoProfileController
{
    public function __construct(
        private readonly BuildRepoProfile $profile,
        private readonly GithubMetadata $metadata,
    ) {}

    public function __invoke(string $owner, string $repo): JsonResponse
    {
        $fullName = $owner.'/'.$repo;
        $data = $this->profile->execute($fullName);
        $data['github'] = $this->metadata->repo($fullName);

        return response()->json($data);
    }
}
