<?php

declare(strict_types=1);

namespace App\Validator;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class UniqueUsernameValidator extends ConstraintValidator
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly Security $security,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueUsername) {
            throw new UnexpectedTypeException($constraint, UniqueUsername::class);
        }

        if (!\is_string($value) || '' === $value) {
            return;
        }

        $currentUser = $this->security->getUser();

        // The current user's own username is not a conflict when they keep it
        if ($this->userRepository->isUsernameTaken($value, $currentUser instanceof User ? $currentUser : null)) {
            $this->context->buildViolation($constraint->message)
                ->setCode(UniqueUsername::IS_TAKEN_ERROR)
                ->addViolation();
        }
    }
}
