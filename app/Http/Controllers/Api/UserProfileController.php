<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\BuildUserProfile;
use App\Github\GithubMetadata;
use Illuminate\Http\JsonResponse;

final class UserProfileController
{
    public function __construct(
        private readonly BuildUserProfile $profile,
        private readonly GithubMetadata $metadata,
    ) {}

    public function __invoke(string $login): JsonResponse
    {
        $data = $this->profile->execute($login);
        $data['github'] = $this->metadata->user($login);

        return response()->json($data);
    }
}
