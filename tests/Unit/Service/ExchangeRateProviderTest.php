<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Enum\Currency;
use App\Exception\ExchangeRatesUnavailable;
use App\Service\ExchangeRateProvider;
use App\Tests\Support\CurrencyApiResponse;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ExchangeRateProviderTest extends TestCase
{
    private const string PRIMARY_URL = 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json';
    private const string FALLBACK_URL = 'https://latest.currency-api.pages.dev/v1/currencies/usd.json';

    public function testRatesAreLoadedFromPrimarySource(): void
    {
        $primaryResponse = CurrencyApiResponse::ok(['uah' => '41.55']);
        $provider = $this->providerWith([$primaryResponse]);

        $rates = $provider->getRates();

        self::assertSame('41.55', $rates->rateFor(Currency::UAH));
        self::assertSame(self::PRIMARY_URL, $primaryResponse->getRequestUrl());
    }

    /**
     * @return iterable<string, array{MockResponse}>
     */
    public static function invalidPrimaryResponses(): iterable
    {
        $valid = CurrencyApiResponse::defaultRates();

        yield 'server error' => [CurrencyApiResponse::serverError()];
        yield 'timeout' => [new MockResponse('', ['error' => 'timeout'])];
        yield 'empty body' => [new MockResponse('')];
        yield 'invalid json' => [new MockResponse('{"usd":')];
        yield 'no rates' => [new MockResponse('{"date":"2026-12-28"}')];
        yield 'rates are not an object' => [new MockResponse('{"usd":"41.5"}')];
        yield 'empty rates' => [new MockResponse('{"usd":{}}')];
        yield 'lacks required currency' => [new MockResponse(CurrencyApiResponse::body(array_diff_key($valid, ['eur' => 1])))];
        yield 'zero rate' => [new MockResponse(CurrencyApiResponse::body([...$valid, 'uah' => '0']))];
        yield 'negative rate' => [new MockResponse(CurrencyApiResponse::body([...$valid, 'uah' => '-41.5']))];
        yield 'non numeric rate' => [new MockResponse(CurrencyApiResponse::body([...$valid, 'uah' => '"abc"']))];
    }

    #[DataProvider('invalidPrimaryResponses')]
    public function testFallbackSourceIsUsedWhenPrimaryIsUnavailable(MockResponse $primaryResponse): void
    {
        $fallbackResponse = CurrencyApiResponse::ok(['uah' => '40']);
        $provider = $this->providerWith([$primaryResponse, $fallbackResponse]);

        $rates = $provider->getRates();

        self::assertSame('40', $rates->rateFor(Currency::UAH));
        self::assertSame(self::FALLBACK_URL, $fallbackResponse->getRequestUrl());
    }

    public function testMissingUsdRateIsNotAnError(): void
    {
        $provider = $this->providerWith([CurrencyApiResponse::ok()]);

        $rates = $provider->getRates();

        self::assertSame('1', $rates->rateFor(Currency::USD));
    }

    public function testUnknownCurrenciesInResponseAreIgnored(): void
    {
        $provider = $this->providerWith([CurrencyApiResponse::ok(['btc' => '0.00001'])]);

        $rates = $provider->getRates();

        self::assertSame(['UAH', 'EUR', 'CZK', 'PLN'], array_keys($rates->rates));
    }

    public function testRateIsKeptAsExactDecimalString(): void
    {
        $provider = $this->providerWith([CurrencyApiResponse::ok(['uah' => '41.50637233'])]);

        $rates = $provider->getRates();

        self::assertSame('41.50637233', $rates->rateFor(Currency::UAH));
    }

    public function testSecondRequestOnSameUtcDayMakesNoHttpRequest(): void
    {
        $httpClient = new MockHttpClient([CurrencyApiResponse::ok()]);
        $clock = new MockClock('2026-12-28 00:01:00 UTC');
        $provider = new ExchangeRateProvider($httpClient, new ArrayAdapter(), $clock);
        $provider->getRates();
        $clock->modify('+23 hours');

        $provider->getRates();

        self::assertSame(1, $httpClient->getRequestsCount());
    }

    public function testRequestOnNextUtcDayRefreshesRates(): void
    {
        $httpClient = new MockHttpClient([CurrencyApiResponse::ok(['uah' => '41']), CurrencyApiResponse::ok(['uah' => '42'])]);
        $clock = new MockClock('2026-12-28 23:59:00 UTC');
        $provider = new ExchangeRateProvider($httpClient, new ArrayAdapter(), $clock);
        $provider->getRates();
        $clock->modify('+2 minutes');

        $rates = $provider->getRates();

        self::assertSame('42', $rates->rateFor(Currency::UAH));
    }

    public function testFailedRefreshKeepsPreviousLoadedAt(): void
    {
        $clock = new MockClock('2026-12-28 09:00:00 UTC');
        $provider = $this->providerWith(
            [CurrencyApiResponse::ok(), CurrencyApiResponse::serverError(), CurrencyApiResponse::serverError()],
            clock: $clock,
        );
        $provider->getRates();
        $clock->modify('+1 day');

        $rates = $provider->getRates();

        self::assertEquals(new DateTimeImmutable('2026-12-28 09:00:00 UTC'), $rates->loadedAt);
    }

    public function testStoredRecordWithoutLoadedAtIsTreatedAsMissing(): void
    {
        $cache = new ArrayAdapter();
        $item = $cache->getItem('exchange_rates');
        $item->set('{"rates":{"UAH":"41.50","EUR":"0.8","CZK":"23.5","PLN":"3.9"}}');
        $cache->save($item);
        $provider = $this->providerWith([CurrencyApiResponse::serverError(), CurrencyApiResponse::serverError()], $cache);

        $this->expectException(ExchangeRatesUnavailable::class);

        $provider->getRates();
    }

    public function testCorruptedStoredRecordIsTreatedAsMissing(): void
    {
        $cache = new ArrayAdapter();
        $item = $cache->getItem('exchange_rates');
        $item->set('not json');
        $cache->save($item);
        $provider = $this->providerWith([CurrencyApiResponse::serverError(), CurrencyApiResponse::serverError()], $cache);

        $this->expectException(ExchangeRatesUnavailable::class);

        $provider->getRates();
    }

    /**
     * @param list<MockResponse> $responses
     */
    private function providerWith(
        array $responses,
        ?ArrayAdapter $cache = null,
        ?MockClock $clock = null,
    ): ExchangeRateProvider {
        return new ExchangeRateProvider(
            new MockHttpClient($responses),
            $cache ?? new ArrayAdapter(),
            $clock ?? new MockClock('2026-12-28 09:00:00 UTC'),
        );
    }
}
