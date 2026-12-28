<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enum;

use App\Enum\ViolationCode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\NotBlank;

final class ViolationCodeTest extends TestCase
{
    public function testNotBlankConstraintCodeMapsToNotBlank(): void
    {
        self::assertSame(ViolationCode::NotBlank, ViolationCode::fromConstraintCode(NotBlank::IS_BLANK_ERROR));
    }

    public function testUnknownConstraintCodeMapsToInvalid(): void
    {
        self::assertSame(ViolationCode::Invalid, ViolationCode::fromConstraintCode('unknown-constraint-code'));
    }

    public function testMissingConstraintCodeMapsToInvalid(): void
    {
        self::assertSame(ViolationCode::Invalid, ViolationCode::fromConstraintCode(null));
    }

    public function testNotBlankHasSnakeCaseValue(): void
    {
        self::assertSame('not_blank', ViolationCode::NotBlank->value);
    }

    public function testInvalidHasSnakeCaseValue(): void
    {
        self::assertSame('invalid', ViolationCode::Invalid->value);
    }
}
