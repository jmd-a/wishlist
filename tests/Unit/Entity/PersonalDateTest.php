<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\MonthDay;
use App\Entity\PersonalDate;
use App\Entity\User;
use App\Enum\Currency;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\UuidV7;

final class PersonalDateTest extends TestCase
{
    public function testPersonalDateWithoutYearRecursEveryYear(): void
    {
        $personalDate = $this->createPersonalDate(null);

        $occurrenceIn2030 = $personalDate->getMonthDay()->occursOn(new DateTimeImmutable('2030-01-01'));
        $occurrenceIn2031 = $personalDate->getMonthDay()->occursOn(new DateTimeImmutable('2031-01-01'));

        self::assertSame('2030-09-13', $occurrenceIn2030->format('Y-m-d'));
        self::assertSame('2031-09-13', $occurrenceIn2031->format('Y-m-d'));
    }

    public function testNewPersonalDateHasUuidV7(): void
    {
        $personalDate = $this->createPersonalDate(2020);

        self::assertInstanceOf(UuidV7::class, $personalDate->getUuid());
    }

    public function testEditingDetailsChangesTitleMonthDayYearAndVisibility(): void
    {
        $personalDate = $this->createPersonalDate(2020);

        $personalDate->editDetails('Graduation', new MonthDay(6, 30), null, true);

        self::assertSame('Graduation', $personalDate->getTitle());
        self::assertSame(6, $personalDate->getMonthDay()->getMonth());
        self::assertSame(30, $personalDate->getMonthDay()->getDay());
        self::assertNull($personalDate->getYear());
        self::assertTrue($personalDate->isPublic());
    }

    // Doctrine also tracks the embedded object by identity, so a new equal object would look like a change
    public function testEditingDetailsWithEqualMonthDayKeepsStoredMonthDay(): void
    {
        $personalDate = $this->createPersonalDate(2020);
        $storedMonthDay = $personalDate->getMonthDay();

        $personalDate->editDetails('Anniversary', new MonthDay(9, 13), 2020, false);

        self::assertSame($storedMonthDay, $personalDate->getMonthDay());
    }

    public function testDeletingSetsDeletedAt(): void
    {
        $personalDate = $this->createPersonalDate(2020);
        $now = new DateTimeImmutable('2026-06-01 10:00:00');

        $personalDate->delete($now);

        self::assertSame($now, $personalDate->getDeletedAt());
    }

    public function testNewPersonalDateIsNotDeleted(): void
    {
        $personalDate = $this->createPersonalDate(2020);

        self::assertNull($personalDate->getDeletedAt());
    }

    private function createPersonalDate(?int $year): PersonalDate
    {
        $user = new User('john', 'hash', 'John', null, new DateTimeImmutable('2000-01-01'), Currency::UAH);

        return new PersonalDate($user, 'Anniversary', new MonthDay(9, 13), $year, false);
    }
}
