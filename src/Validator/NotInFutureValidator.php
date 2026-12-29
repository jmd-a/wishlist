<?php

declare(strict_types=1);

namespace App\Validator;

use DateTimeInterface;
use DateTimeZone;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class NotInFutureValidator extends ConstraintValidator
{
    private const string BUSINESS_TIME_ZONE = 'Europe/Kyiv';

    public function __construct(private readonly ClockInterface $clock)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof NotInFuture) {
            throw new UnexpectedTypeException($constraint, NotInFuture::class);
        }

        if (!$value instanceof DateTimeInterface) {
            return;
        }

        $today = $this->clock->now()->setTimezone(new DateTimeZone(self::BUSINESS_TIME_ZONE))->format('Y-m-d');

        // Compared as calendar dates: a birth date carries no time of day
        if ($value->format('Y-m-d') > $today) {
            $this->context->buildViolation($constraint->message)
                ->setCode(NotInFuture::IS_IN_FUTURE_ERROR)
                ->addViolation();
        }
    }
}
