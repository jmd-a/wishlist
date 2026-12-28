<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Enum\Currency;
use App\Exception\ExchangeRatesUnavailable;
use DateTimeImmutable;
use DateTimeZone;

final readonly class ExchangeRates
{
    /**
     * @param array<string, numeric-string> $rates units of the currency per one USD, keyed by Currency value; USD is not stored
     */
    public function __construct(
        public DateTimeImmutable $loadedAt,
        public array $rates,
    ) {
    }

    /**
     * @return numeric-string
     */
    public function rateFor(Currency $currency): string
    {
        if (Currency::USD === $currency) {
            return '1';
        }

        return $this->rates[$currency->value] ?? throw new ExchangeRatesUnavailable();
    }

    public function isLoadedOn(DateTimeImmutable $now): bool
    {
        $utc = new DateTimeZone('UTC');

        return $this->loadedAt->setTimezone($utc)->format('Y-m-d') === $now->setTimezone($utc)->format('Y-m-d');
    }
}
