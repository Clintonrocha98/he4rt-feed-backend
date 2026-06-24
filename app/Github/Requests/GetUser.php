<?php

declare(strict_types=1);

namespace App\Github\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

final class GetUser extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $login) {}

    public function resolveEndpoint(): string
    {
        return '/users/'.$this->login;
    }
}
