<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\BuildItemDetail;
use App\Github\GithubMetadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ItemDetailController
{
    public function __construct(
        private readonly BuildItemDetail $detail,
        private readonly GithubMetadata $metadata,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $repo = (string) $request->query('repo');
        $type = (string) $request->query('type');
        $number = (int) $request->query('ref');

        $data = $this->detail->execute($repo, $type, $number);

        if ($data === null) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $data['body'] = $this->metadata->body($repo, $type, $number);

        return response()->json($data);
    }
}
