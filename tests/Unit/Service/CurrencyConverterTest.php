<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Enum\Currency;
use App\Exception\ExchangeRatesUnavailable;
use App\Service\CurrencyConverter;
use App\Service\ExchangeRateProvider;
use App\Tests\Support\CurrencyApiResponse;
use App\ValueObject\Money;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class CurrencyConverterTest extends TestCase
{
    public function testConverterConvertsThroughUsd(): void
    {
        $converter = $this->converterWith(CurrencyApiResponse::ok(['uah' => '41.50']));

        $result = $converter->convert(new Money(10000, Currency::UAH), Currency::USD);

        self::assertEquals(new Money(241, Currency::USD), $result);
    }

    public function testConverterConvertsFromUsd(): void
    {
        $converter = $this->converterWith(CurrencyApiResponse::ok(['uah' => '41.50']));

        $result = $converter->convert(new Money(100, Currency::USD), Currency::UAH);

        self::assertEquals(new Money(4150, Currency::UAH), $result);
    }

    public function testConverterConvertsBetweenTwoNonUsdCurrencies(): void
    {
        $converter = $this->converterWith(CurrencyApiResponse::ok(['eur' => '0.8', 'uah' => '40']));

        $result = $converter->convert(new Money(1000, Currency::EUR), Currency::UAH);

        self::assertEquals(new Money(50000, Currency::UAH), $result);
    }

    public function testConversionRoundsToMinorUnits(): void
    {
        $converter = $this->converterWith(CurrencyApiResponse::ok(['uah' => '41.5050']));

        $result = $converter->convert(new Money(100, Currency::USD), Currency::UAH);

        self::assertEquals(new Money(4151, Currency::UAH), $result);
    }

    public function testLargeAmountIsConvertedWithoutPrecisionLoss(): void
    {
        $converter = $this->converterWith(CurrencyApiResponse::ok(['uah' => '41.12345678901']));

        $result = $converter->convert(new Money(900000000000000, Currency::USD), Currency::UAH);

        self::assertEquals(new Money(37011111110109000, Currency::UAH), $result);
    }

    public function testConversionToSameCurrencyReturnsSameMoneyWithoutLoadingRates(): void
    {
        $httpClient = new MockHttpClient([]);
        $converter = new CurrencyConverter(
            new ExchangeRateProvider($httpClient, new ArrayAdapter(), new MockClock('2026-12-28 09:00:00 UTC')),
        );
        $money = new Money(10000, Currency::UAH);

        $result = $converter->convert($money, Currency::UAH);

        self::assertSame($money, $result);
        self::assertSame(0, $httpClient->getRequestsCount());
    }

    public function testLastLoadedRatesAreUsedWhenSourcesAreUnavailable(): void
    {
        $clock = new MockClock('2026-12-28 09:00:00 UTC');
        $converter = $this->converterWith(
            CurrencyApiResponse::ok(['uah' => '41.50']),
            clock: $clock,
            moreResponses: [CurrencyApiResponse::serverError(), CurrencyApiResponse::serverError()],
        );
        $converter->convert(new Money(100, Currency::USD), Currency::UAH);
        $clock->modify('+1 day');

        $result = $converter->convert(new Money(10000, Currency::UAH), Currency::USD);

        self::assertEquals(new Money(241, Currency::USD), $result);
    }

    public function testConversionFailsWhenNoRatesWereEverLoaded(): void
    {
        $converter = $this->converterWith(CurrencyApiResponse::serverError(), moreResponses: [CurrencyApiResponse::serverError()]);

        $this->expectException(ExchangeRatesUnavailable::class);

        $converter->convert(new Money(100, Currency::USD), Currency::UAH);
    }

    /**
     * @param list<MockResponse> $moreResponses
     */
    private function converterWith(
        MockResponse $firstResponse,
        ?MockClock $clock = null,
        array $moreResponses = [],
    ): CurrencyConverter {
        return new CurrencyConverter(new ExchangeRateProvider(
            new MockHttpClient([$firstResponse, ...$moreResponses]),
            new ArrayAdapter(),
            $clock ?? new MockClock('2026-12-28 09:00:00 UTC'),
        ));
    }
}
