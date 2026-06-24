<?php

declare(strict_types=1);

namespace App\Github\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

final class GetRelease extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $repo,
        private readonly int $id,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/repos/'.$this->repo.'/releases/'.$this->id;
    }
}
