<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\Currency;
use App\ValueObject\Money;
use RoundingMode;

final readonly class CurrencyConverter
{
    private const int CALCULATION_SCALE = 20;

    public function __construct(
        private ExchangeRateProvider $exchangeRateProvider,
    ) {
    }

    public function convert(Money $money, Currency $targetCurrency): Money
    {
        if ($money->currency === $targetCurrency) {
            return $money;
        }

        $rates = $this->exchangeRateProvider->getRates();
        $sourceRate = $rates->rateFor($money->currency);
        $targetRate = $rates->rateFor($targetCurrency);

        // All supported currencies share the same minor-unit multiplier, so it cancels out
        $targetAmountMinor = bcdiv(
            bcmul((string) $money->amountMinor, $targetRate, self::CALCULATION_SCALE),
            $sourceRate,
            self::CALCULATION_SCALE,
        );

        return new Money((int) bcround($targetAmountMinor, 0, RoundingMode::HalfAwayFromZero), $targetCurrency);
    }
}
