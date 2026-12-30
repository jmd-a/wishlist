<?php

declare(strict_types=1);

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_CLASS)]
final class ValidPersonalDate extends Constraint
{
    public const string IMPOSSIBLE_DAY_ERROR = '3e8a7b52-91c4-4d0f-b6a3-7f2d5c1e8a04';

    protected const array ERROR_NAMES = [
        self::IMPOSSIBLE_DAY_ERROR => 'IMPOSSIBLE_DAY_ERROR',
    ];

    public string $message = 'impossible_day';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
