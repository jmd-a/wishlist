<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Enum\Currency;
use App\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testMoneyKeepsAmountInMinorUnits(): void
    {
        $money = new Money(12345, Currency::UAH);

        self::assertSame(12345, $money->amountMinor);
    }

    public function testMoneyKeepsCurrency(): void
    {
        $money = new Money(100, Currency::EUR);

        self::assertSame(Currency::EUR, $money->currency);
    }

    public function testMoneyAllowsZeroAmount(): void
    {
        $money = new Money(0, Currency::USD);

        self::assertSame(0, $money->amountMinor);
    }
}
