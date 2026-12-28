<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

final class CurrencyApiResponse
{
    /**
     * @param array<string, string> $usdRates lower-case currency code => literal JSON number
     */
    public static function body(array $usdRates): string
    {
        $members = [];
        foreach ($usdRates as $code => $literal) {
            $members[] = '"'.$code.'":'.$literal;
        }

        return '{"date":"2026-12-28","usd":{'.implode(',', $members).'}}';
    }

    /**
     * @param array<string, string> $overrides lower-case currency code => literal JSON number
     */
    public static function ok(array $overrides = []): MockResponse
    {
        return new MockResponse(self::body(array_replace(self::defaultRates(), $overrides)));
    }

    public static function serverError(): MockResponse
    {
        return new MockResponse('', ['http_code' => 503]);
    }

    /**
     * @return array<string, string>
     */
    public static function defaultRates(): array
    {
        return ['uah' => '41.50', 'eur' => '0.8', 'czk' => '23.5', 'pln' => '3.9'];
    }
}
