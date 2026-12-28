<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enum;

use App\Enum\ErrorCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ErrorCodeTest extends TestCase
{
    public function testErrorCodeHasOnlyAgreedValues(): void
    {
        $expected = [
            ErrorCode::Unauthorized,
            ErrorCode::Forbidden,
            ErrorCode::NotFound,
            ErrorCode::Conflict,
            ErrorCode::ValidationFailed,
            ErrorCode::RateLimited,
        ];

        self::assertSame($expected, ErrorCode::cases());
    }

    #[DataProvider('errorCodeValues')]
    public function testErrorCodeCaseHasItsSnakeCaseValue(ErrorCode $errorCode, string $expectedValue): void
    {
        self::assertSame($expectedValue, $errorCode->value);
    }

    #[DataProvider('listedHttpStatuses')]
    public function testListedHttpStatusMapsToErrorCode(int $statusCode, ErrorCode $expectedErrorCode): void
    {
        self::assertSame($expectedErrorCode, ErrorCode::tryFromHttpStatus($statusCode));
    }

    #[DataProvider('unlistedHttpStatuses')]
    public function testUnlistedHttpStatusHasNoErrorCode(int $statusCode): void
    {
        self::assertNull(ErrorCode::tryFromHttpStatus($statusCode));
    }

    /**
     * @return iterable<string, array{ErrorCode, string}>
     */
    public static function errorCodeValues(): iterable
    {
        yield 'unauthorized' => [ErrorCode::Unauthorized, 'unauthorized'];
        yield 'forbidden' => [ErrorCode::Forbidden, 'forbidden'];
        yield 'not found' => [ErrorCode::NotFound, 'not_found'];
        yield 'conflict' => [ErrorCode::Conflict, 'conflict'];
        yield 'validation failed' => [ErrorCode::ValidationFailed, 'validation_failed'];
        yield 'rate limited' => [ErrorCode::RateLimited, 'rate_limited'];
    }

    /**
     * @return iterable<string, array{int, ErrorCode}>
     */
    public static function listedHttpStatuses(): iterable
    {
        yield '401' => [401, ErrorCode::Unauthorized];
        yield '403' => [403, ErrorCode::Forbidden];
        yield '404' => [404, ErrorCode::NotFound];
        yield '409' => [409, ErrorCode::Conflict];
        yield '422' => [422, ErrorCode::ValidationFailed];
        yield '429' => [429, ErrorCode::RateLimited];
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function unlistedHttpStatuses(): iterable
    {
        yield '400' => [400];
        yield '405' => [405];
        yield '500' => [500];
    }
}
