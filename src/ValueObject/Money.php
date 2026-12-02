<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Enum\Currency;

final readonly class Money
{
    public function __construct(
        public int $amountMinor,
        public Currency $currency,
    ) {
    }
}
