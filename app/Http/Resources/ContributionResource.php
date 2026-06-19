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
        return [
            'id' => $this->id,
            'type' => $this->humanType(),
            'actor' => [
                'login' => $this->actor_login,
                'avatar_url' => $this->actor_id !== null
                    ? "https://avatars.githubusercontent.com/u/{$this->actor_id}?v=4"
                    : null,
            ],
            'repo' => [
                'name' => $this->repo,
                'url' => 'https://github.com/'.$this->repo,
            ],
            'title' => (string) ($this->metadata['title'] ?? $this->metadata['name'] ?? $this->metadata['tag_name'] ?? ''),
            'target_url' => $this->metadata['url'] ?? null,
            'meta' => [
                'additions' => $this->metadata['additions'] ?? null,
                'deletions' => $this->metadata['deletions'] ?? null,
                'content' => $this->metadata['content'] ?? null,
            ],
            'occurred_at' => $this->occurred_at?->toIso8601String(),
        ];
    }

    private function humanType(): string
    {
        return match ($this->type) {
            ContributionType::Pr => ($this->metadata['merged'] ?? false) ? 'pr.merged' : 'pr.'.($this->metadata['state'] ?? 'open'),
            ContributionType::Issue => 'issue.'.($this->metadata['state'] ?? 'open'),
            default => $this->type->value,
        };
    }
}
