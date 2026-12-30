<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\MonthDay;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MonthDayTest extends TestCase
{
    public function testFebruary29OccursOnFebruary28InNonLeapYear(): void
    {
        $monthDay = new MonthDay(2, 29);

        $occurrence = $monthDay->occursOn(new DateTimeImmutable('2025-01-01'));

        self::assertSame('2025-02-28', $occurrence->format('Y-m-d'));
    }

    public function testFebruary29OccursOnFebruary29InLeapYear(): void
    {
        $monthDay = new MonthDay(2, 29);

        $occurrence = $monthDay->occursOn(new DateTimeImmutable('2024-01-01'));

        self::assertSame('2024-02-29', $occurrence->format('Y-m-d'));
    }

    public function testOccurrenceIsInYearOfGivenDate(): void
    {
        $monthDay = new MonthDay(9, 13);

        $occurrence = $monthDay->occursOn(new DateTimeImmutable('2031-05-20 15:30:00'));

        self::assertSame('2031-09-13 00:00:00', $occurrence->format('Y-m-d H:i:s'));
    }

    #[DataProvider('daysBeyondEndOfMonth')]
    public function testDayBeyondEndOfMonthIsInvalid(int $month, int $day): void
    {
        self::assertFalse(MonthDay::isValid($month, $day));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function daysBeyondEndOfMonth(): iterable
    {
        yield '31 April' => [4, 31];
        yield '31 June' => [6, 31];
        yield '31 September' => [9, 31];
        yield '31 November' => [11, 31];
        yield '30 February' => [2, 30];
    }

    public function testFebruary29IsValid(): void
    {
        self::assertTrue(MonthDay::isValid(2, 29));
    }

    #[DataProvider('monthsOutOfRange')]
    public function testMonthOutOfRangeIsInvalid(int $month): void
    {
        self::assertFalse(MonthDay::isValid($month, 1));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function monthsOutOfRange(): iterable
    {
        yield 'zero' => [0];
        yield 'thirteen' => [13];
    }

    public function testMonthDaysWithSameMonthAndDayAreEqual(): void
    {
        self::assertTrue((new MonthDay(9, 13))->equals(new MonthDay(9, 13)));
    }

    public function testMonthDaysWithDifferentDayAreNotEqual(): void
    {
        self::assertFalse((new MonthDay(9, 13))->equals(new MonthDay(9, 14)));
    }

    public function testInvalidMonthDayCannotBeCreated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MonthDay(4, 31);
    }
}
