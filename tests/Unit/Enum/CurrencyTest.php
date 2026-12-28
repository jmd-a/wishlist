<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enum;

use App\Enum\Currency;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function testCurrencyHasOnlySupportedCodes(): void
    {
        $expected = [Currency::UAH, Currency::USD, Currency::EUR, Currency::CZK, Currency::PLN];

        self::assertSame($expected, Currency::cases());
    }

    #[DataProvider('currencyCodes')]
    public function testCurrencyCaseHasItsCodeAsValue(Currency $currency, string $expectedValue): void
    {
        self::assertSame($expectedValue, $currency->value);
    }

    /**
     * @return iterable<string, array{Currency, string}>
     */
    public static function currencyCodes(): iterable
    {
        yield 'UAH' => [Currency::UAH, 'UAH'];
        yield 'USD' => [Currency::USD, 'USD'];
        yield 'EUR' => [Currency::EUR, 'EUR'];
        yield 'CZK' => [Currency::CZK, 'CZK'];
        yield 'PLN' => [Currency::PLN, 'PLN'];
    }
}
