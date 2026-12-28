<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Enum\Currency;
use App\Exception\ExchangeRatesUnavailable;
use App\ValueObject\ExchangeRates;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ExchangeRatesTest extends TestCase
{
    public function testUsdRateIsOne(): void
    {
        $rates = new ExchangeRates(new DateTimeImmutable('2026-12-28 09:00:00 UTC'), []);

        self::assertSame('1', $rates->rateFor(Currency::USD));
    }

    public function testMissingRateMakesRatesUnavailable(): void
    {
        $rates = new ExchangeRates(new DateTimeImmutable('2026-12-28 09:00:00 UTC'), []);

        $this->expectException(ExchangeRatesUnavailable::class);

        $rates->rateFor(Currency::UAH);
    }

    public function testRatesLoadedTodayInUtcAreCurrent(): void
    {
        $rates = new ExchangeRates(new DateTimeImmutable('2026-12-28 00:01:00 UTC'), []);

        self::assertTrue($rates->isLoadedOn(new DateTimeImmutable('2026-12-28 23:59:00 UTC')));
    }

    public function testRatesLoadedYesterdayInUtcAreNotCurrent(): void
    {
        $rates = new ExchangeRates(new DateTimeImmutable('2026-12-27 23:59:00 UTC'), []);

        self::assertFalse($rates->isLoadedOn(new DateTimeImmutable('2026-12-28 00:01:00 UTC')));
    }
}
