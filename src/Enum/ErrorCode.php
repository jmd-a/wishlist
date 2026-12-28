<?php

declare(strict_types=1);

namespace App\Enum;

enum ErrorCode: string
{
    case Unauthorized = 'unauthorized';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case Conflict = 'conflict';
    case ValidationFailed = 'validation_failed';
    case RateLimited = 'rate_limited';

    public static function tryFromHttpStatus(int $statusCode): ?self
    {
        return match ($statusCode) {
            401 => self::Unauthorized,
            403 => self::Forbidden,
            404 => self::NotFound,
            409 => self::Conflict,
            422 => self::ValidationFailed,
            429 => self::RateLimited,
            default => null,
        };
    }
}
