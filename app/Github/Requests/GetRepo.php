<?php

declare(strict_types=1);

namespace App\Github\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

final class GetRepo extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $fullName) {}

    public function resolveEndpoint(): string
    {
        return '/repos/'.$this->fullName;
    }
}
