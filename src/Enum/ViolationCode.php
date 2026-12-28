<?php

declare(strict_types=1);

namespace App\Enum;

use Symfony\Component\Validator\Constraints\NotBlank;

enum ViolationCode: string
{
    case NotBlank = 'not_blank';
    case Invalid = 'invalid';

    public static function fromConstraintCode(?string $constraintCode): self
    {
        return match ($constraintCode) {
            NotBlank::IS_BLANK_ERROR => self::NotBlank,
            default => self::Invalid,
        };
    }
}
