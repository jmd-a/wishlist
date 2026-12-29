<?php

declare(strict_types=1);

namespace App\Service;

use App\Validator\UniqueUsername;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class UsernameTakenFailure
{
    public static function create(object $request, ?string $username): ValidationFailedException
    {
        $violation = new ConstraintViolation(
            message: 'username_taken',
            messageTemplate: null,
            parameters: [],
            root: $request,
            propertyPath: 'username',
            invalidValue: $username,
            code: UniqueUsername::IS_TAKEN_ERROR,
        );

        return new ValidationFailedException($request, new ConstraintViolationList([$violation]));
    }
}
