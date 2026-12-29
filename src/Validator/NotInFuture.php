<?php

declare(strict_types=1);

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class NotInFuture extends Constraint
{
    public const string IS_IN_FUTURE_ERROR = '9d4f6c1e-2b7a-4e35-8c60-4a1f5b9e7d22';

    protected const array ERROR_NAMES = [
        self::IS_IN_FUTURE_ERROR => 'IS_IN_FUTURE_ERROR',
    ];

    public string $message = 'date_in_future';
}
