<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Embeddable]
final readonly class MonthDay
{
    // February allows 29: a leap-day date is valid and shifts to 28 February in other years
    private const array MAX_DAYS_IN_MONTH = [1 => 31, 2 => 29, 3 => 31, 4 => 30, 5 => 31, 6 => 30, 7 => 31, 8 => 31, 9 => 30, 10 => 31, 11 => 30, 12 => 31];

    public function __construct(
        #[ORM\Column(type: Types::SMALLINT)]
        private int $month,
        #[ORM\Column(type: Types::SMALLINT)]
        private int $day,
    ) {
        if (!self::isValid($month, $day)) {
            throw new InvalidArgumentException(\sprintf('"%d-%d" is not a valid month and day.', $month, $day));
        }
    }

    public static function isValid(int $month, int $day): bool
    {
        return isset(self::MAX_DAYS_IN_MONTH[$month]) && $day >= 1 && $day <= self::MAX_DAYS_IN_MONTH[$month];
    }

    public function getMonth(): int
    {
        return $this->month;
    }

    public function getDay(): int
    {
        return $this->day;
    }

    public function equals(self $other): bool
    {
        return $this->month === $other->month && $this->day === $other->day;
    }

    public function occursOn(DateTimeImmutable $date): DateTimeImmutable
    {
        $year = (int) $date->format('Y');
        $isLeapDayInCommonYear = 2 === $this->month && 29 === $this->day && '0' === $date->format('L');
        $day = $isLeapDayInCommonYear ? 28 : $this->day;

        return $date->setDate($year, $this->month, $day)->setTime(0, 0);
    }
}
