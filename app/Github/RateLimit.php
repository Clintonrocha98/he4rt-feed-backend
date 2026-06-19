<?php

declare(strict_types=1);

namespace App\Github;

use Illuminate\Support\Facades\Date;
use Saloon\Exceptions\Request\RequestException;

/**
 * Interpreta uma falha do GitHub para identificar (e descrever) um rate limit.
 */
final class RateLimit
{
    public static function matches(RequestException $exception): bool
    {
        $response = $exception->getResponse();

        return $response->status() === 403
            && ($response->header('X-RateLimit-Remaining') === '0'
                || str_contains(mb_strtolower($response->body()), 'rate limit'));
    }

    public static function resetHint(RequestException $exception): string
    {
        $reset = $exception->getResponse()->header('X-RateLimit-Reset');

        return is_numeric($reset)
            ? sprintf(' (reset ~%s)', Date::createFromTimestamp((int) $reset)->format('H:i'))
            : '';
    }

    public static function secondsUntilReset(RequestException $exception): int
    {
        $reset = $exception->getResponse()->header('X-RateLimit-Reset');

        if (! is_numeric($reset)) {
            return 60;
        }

        return max(1, min((int) $reset - Date::now()->getTimestamp(), 3_600));
    }
}
