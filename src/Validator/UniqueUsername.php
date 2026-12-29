<?php

declare(strict_types=1);

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class UniqueUsername extends Constraint
{
    public const string IS_TAKEN_ERROR = '5c0b3e2a-6a4c-4f0e-9a52-0d3b8e7f1c11';

    protected const array ERROR_NAMES = [
        self::IS_TAKEN_ERROR => 'IS_TAKEN_ERROR',
    ];

    public string $message = 'username_taken';
}
