<?php

declare(strict_types=1);

namespace App\Validator;

use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class UniqueUsernameValidator extends ConstraintValidator
{
    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueUsername) {
            throw new UnexpectedTypeException($constraint, UniqueUsername::class);
        }

        if (!\is_string($value) || '' === $value) {
            return;
        }

        if ($this->userRepository->isUsernameTaken($value)) {
            $this->context->buildViolation($constraint->message)
                ->setCode(UniqueUsername::IS_TAKEN_ERROR)
                ->addViolation();
        }
    }
}
