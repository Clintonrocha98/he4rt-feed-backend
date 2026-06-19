<?php

declare(strict_types=1);

namespace App\Github\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

final class ListOrgRepositories extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $org,
        private readonly int $page = 1,
        private readonly int $perPage = 100,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/orgs/'.$this->org.'/repos';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return ['type' => 'public', 'per_page' => $this->perPage, 'page' => $this->page];
    }
}
