<?php

declare(strict_types=1);

namespace App\Tests\Integration\Service;

use App\Service\ExchangeRateProvider;
use App\Tests\Support\CurrencyApiResponse;
use Psr\Cache\CacheItemPoolInterface;
use Redis;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ExchangeRateProviderRedisTest extends KernelTestCase
{
    private const string CACHE_KEY = 'exchange_rates';

    private CacheItemPoolInterface $cache;
    private Redis $redis;

    protected function setUp(): void
    {
        self::bootKernel();
        $cache = self::getContainer()->get(CacheItemPoolInterface::class);
        self::assertInstanceOf(CacheItemPoolInterface::class, $cache);
        $this->cache = $cache;
        $this->cache->deleteItem(self::CACHE_KEY);

        $redis = RedisAdapter::createConnection($_ENV['REDIS_URL']);
        \assert($redis instanceof Redis);
        $this->redis = $redis;
    }

    public function testLoadedRatesAreStoredInRedisWithLoadedAtInUtc(): void
    {
        $provider = $this->providerWith([CurrencyApiResponse::ok()], new MockClock('2026-12-28 09:00:00 UTC'));

        $provider->getRates();

        $stored = json_decode((string) $this->cache->getItem(self::CACHE_KEY)->get(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('2026-12-28T09:00:00+00:00', $stored['loadedAt']);
        self::assertSame(['UAH', 'EUR', 'CZK', 'PLN'], array_keys($stored['rates']));
    }

    public function testStoredRatesExpireNoEarlierThanThirtyDays(): void
    {
        $provider = $this->providerWith([CurrencyApiResponse::ok()], new MockClock('2026-12-28 09:00:00 UTC'));

        $provider->getRates();

        $redisKeys = $this->redis->keys('*'.self::CACHE_KEY);
        self::assertGreaterThanOrEqual(30 * 86400 - 60, $this->redis->ttl($redisKeys[0]));
    }

    public function testRefreshReplacesExistingRecordInsteadOfAddingNew(): void
    {
        $clock = new MockClock('2026-12-28 09:00:00 UTC');
        $provider = $this->providerWith([CurrencyApiResponse::ok(), CurrencyApiResponse::ok()], $clock);
        $provider->getRates();
        $clock->modify('+1 day');

        $provider->getRates();

        $stored = json_decode((string) $this->cache->getItem(self::CACHE_KEY)->get(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertCount(1, $this->redis->keys('*'.self::CACHE_KEY));
        self::assertSame('2026-12-29T09:00:00+00:00', $stored['loadedAt']);
    }

    /**
     * @param list<MockResponse> $responses
     */
    private function providerWith(array $responses, MockClock $clock): ExchangeRateProvider
    {
        return new ExchangeRateProvider(new MockHttpClient($responses), $this->cache, $clock);
    }
}
