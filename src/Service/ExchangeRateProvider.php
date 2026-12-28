<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\Currency;
use App\Exception\ExchangeRatesUnavailable;
use App\ValueObject\ExchangeRates;
use DateInterval;
use DateMalformedStringException;
use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class ExchangeRateProvider
{
    private const array SOURCE_URLS = [
        'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json',
        'https://latest.currency-api.pages.dev/v1/currencies/usd.json',
    ];
    private const string CACHE_KEY = 'exchange_rates';
    private const string CACHE_LIFETIME = 'P30D';
    private const float SOURCE_TIMEOUT_SECONDS = 3.0;
    private const string DECIMAL_PATTERN = '/^\d+(\.\d+)?$/';

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheItemPoolInterface $cache,
        private ClockInterface $clock,
    ) {
    }

    public function getRates(): ExchangeRates
    {
        $now = $this->clock->now();
        $storedRates = $this->loadStoredRates();

        if (null !== $storedRates && $storedRates->isLoadedOn($now)) {
            return $storedRates;
        }

        foreach (self::SOURCE_URLS as $url) {
            $freshRates = $this->fetchFrom($url, $now);
            if (null !== $freshRates) {
                $this->storeRates($freshRates);

                return $freshRates;
            }
        }

        return $storedRates ?? throw new ExchangeRatesUnavailable();
    }

    private function fetchFrom(string $url, DateTimeImmutable $now): ?ExchangeRates
    {
        try {
            $response = $this->httpClient->request('GET', $url, ['timeout' => self::SOURCE_TIMEOUT_SECONDS]);
            $statusCode = $response->getStatusCode();
            $body = $response->getContent(false);
        } catch (HttpClientException) {
            return null;
        }

        if ($statusCode < 200 || $statusCode >= 300 || '' === $body) {
            return null;
        }

        try {
            $decoded = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (!\is_array($decoded) || !isset($decoded['usd']) || !\is_array($decoded['usd'])) {
            return null;
        }

        $sourceRates = [];
        foreach (Currency::cases() as $currency) {
            $sourceRates[$currency->value] = $decoded['usd'][strtolower($currency->value)] ?? null;
        }

        return $this->buildRates($now, $sourceRates);
    }

    /**
     * @param array<string, mixed> $sourceRates raw rate per Currency value; USD may be absent
     */
    private function buildRates(DateTimeImmutable $loadedAt, array $sourceRates): ?ExchangeRates
    {
        $rates = [];
        foreach (Currency::cases() as $currency) {
            if (Currency::USD === $currency) {
                continue;
            }

            $rate = $this->normalizeRate($sourceRates[$currency->value] ?? null);
            if (null === $rate) {
                return null;
            }
            $rates[$currency->value] = $rate;
        }

        return new ExchangeRates($loadedAt, $rates);
    }

    /**
     * @return numeric-string|null
     */
    private function normalizeRate(mixed $rawRate): ?string
    {
        // json_decode yields floats; the shortest round-trip form keeps the source digits
        $rate = match (true) {
            \is_int($rawRate) => (string) $rawRate,
            \is_float($rawRate) => json_encode($rawRate),
            \is_string($rawRate) => $rawRate,
            default => null,
        };

        if (!\is_string($rate) || 1 !== preg_match(self::DECIMAL_PATTERN, $rate) || !is_numeric($rate)) {
            return null;
        }

        // bccomp without scale would truncate 0.8 to 0, so positivity is checked by a non-zero digit
        return 1 === preg_match('/[1-9]/', $rate) ? $rate : null;
    }

    private function loadStoredRates(): ?ExchangeRates
    {
        $item = $this->cache->getItem(self::CACHE_KEY);
        $stored = $item->get();
        if (!$item->isHit() || !\is_string($stored)) {
            return null;
        }

        try {
            $decoded = json_decode($stored, true, 512, \JSON_THROW_ON_ERROR);
            if (!\is_array($decoded) || !\is_string($decoded['loadedAt'] ?? null) || !\is_array($decoded['rates'] ?? null)) {
                return null;
            }

            $loadedAt = new DateTimeImmutable($decoded['loadedAt']);
        } catch (JsonException|DateMalformedStringException) {
            return null;
        }

        /** @var array<string, mixed> $storedRates */
        $storedRates = $decoded['rates'];

        return $this->buildRates($loadedAt, $storedRates);
    }

    private function storeRates(ExchangeRates $rates): void
    {
        $item = $this->cache->getItem(self::CACHE_KEY);
        $item->set(json_encode([
            'loadedAt' => $rates->loadedAt->setTimezone(new DateTimeZone('UTC'))->format(\DATE_ATOM),
            'rates' => $rates->rates,
        ], \JSON_THROW_ON_ERROR));
        $item->expiresAfter(new DateInterval(self::CACHE_LIFETIME));

        $this->cache->save($item);
    }
}
