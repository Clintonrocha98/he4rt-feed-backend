<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\GithubRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GithubRepository
 */
final class RepositoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'full_name' => $this->full_name,
            'url' => 'https://github.com/'.$this->full_name,
        ];
    }
}
