<?php

declare(strict_types=1);

namespace App\Tests\Support;

use LogicException;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Container\ContainerInterface;

final class LoginAttempts
{
    // Attempts are counted in Redis, which the test transaction does not roll back
    public static function forget(ContainerInterface $container): void
    {
        $pool = $container->get('cache.rate_limiter');

        if (!$pool instanceof CacheItemPoolInterface) {
            throw new LogicException('The rate limiter cache pool is missing.');
        }

        $pool->clear();
    }
}
