<?php

declare(strict_types=1);

namespace App\Validator;

use App\Dto\Request\PersonalDateRequest;
use App\Entity\MonthDay;
use DateTimeImmutable;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ValidPersonalDateValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidPersonalDate) {
            throw new UnexpectedTypeException($constraint, ValidPersonalDate::class);
        }

        if (!$value instanceof PersonalDateRequest) {
            throw new UnexpectedTypeException($value, PersonalDateRequest::class);
        }

        // Missing or out-of-range values are reported by the field constraints
        if (null === $value->month || null === $value->day || $value->month < 1 || $value->month > 12 || $value->day < 1 || $value->day > 31) {
            return;
        }

        if (!MonthDay::isValid($value->month, $value->day)) {
            $this->context->buildViolation($constraint->message)
                ->atPath('day')
                ->setCode(ValidPersonalDate::IMPOSSIBLE_DAY_ERROR)
                ->addViolation();

            return;
        }

        if (null === $value->year || $value->year < 1) {
            return;
        }

        // The full date is the day in the event year, so 29 February in a common year counts as 28 February
        $eventDate = (new MonthDay($value->month, $value->day))
            ->occursOn((new DateTimeImmutable('@0'))->setDate($value->year, 1, 1));

        $this->context->getValidator()
            ->inContext($this->context)
            ->atPath('year')
            ->validate($eventDate, new NotInFuture());
    }
}
