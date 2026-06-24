<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ContributionType;
use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Contribution
 */
final class ContributionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $metadata = $this->metadata ?? [];

        return [
            'id' => $this->id,
            'external_ref' => $this->external_ref,
            'target_ref' => $this->target_ref,
            'type' => $this->humanType($metadata),
            'actor' => [
                'login' => $this->actor_login,
                'avatar_url' => $this->actor_id !== null
                    ? "https://avatars.githubusercontent.com/u/{$this->actor_id}?v=4"
                    : null,
            ],
            'repo' => ['name' => $this->repo, 'url' => 'https://github.com/'.$this->repo],
            'title' => (string) ($metadata['title'] ?? $metadata['name'] ?? $metadata['tag_name'] ?? ''),
            'target_url' => $metadata['url'] ?? null,
            'meta' => [
                'additions' => $metadata['additions'] ?? null,
                'deletions' => $metadata['deletions'] ?? null,
                'changed_files' => $metadata['changed_files'] ?? null,
                'content' => $metadata['content'] ?? null,
                'reactions_count' => (int) ($this->reactions_count ?? 0),
                'comments_count' => (int) ($this->comments_count ?? 0),
            ],
            'occurred_at' => $this->occurred_at?->toIso8601String(),
        ];
    }

    private function humanType(array $metadata): string
    {
        return match ($this->type) {
            ContributionType::Pr => ($metadata['merged'] ?? false) ? 'pr.merged' : 'pr.'.($metadata['state'] ?? 'open'),
            ContributionType::Issue => 'issue.'.($metadata['state'] ?? 'open'),
            default => $this->type->value,
        };
    }
}
