<?php

declare(strict_types=1);

namespace App\Service\Currency;

use App\Exception\ExchangeRateUnavailableException;
use App\Interface\ExchangeRateProviderInterface;
use App\ValueObject\Currency;
use App\ValueObject\ExchangeRate;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches live exchange rates from openexchangerates.org.
 *
 * The free tier uses USD as the fixed base currency.
 * For non-USD conversions we chain: from → USD → to.
 *
 * Responses are cached to reduce API quota usage.
 */
final class OpenExchangeRatesClient implements ExchangeRateProviderInterface
{
    /**
     * The free plan always returns rates relative to USD.
     */
    private const BASE_CURRENCY = 'USD';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheItemPoolInterface $cache,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $cacheTtl,
    ) {
    }

    public function getRate(Currency $from, Currency $to): ExchangeRate
    {
        // Same currency — rate is always 1
        if ($from->equals($to)) {
            return new ExchangeRate($from, $to, 1.0);
        }

        $rates = $this->fetchRates();

        // All rates from openexchangerates are relative to USD base.
        // To convert EUR → JPY: (1 USD = X JPY) / (1 USD = Y EUR) = Z EUR/JPY
        $fromRate = $this->extractRate($rates, $from);
        $toRate   = $this->extractRate($rates, $to);

        // rate = toRate / fromRate (both relative to USD)
        $conversionRate = $toRate / $fromRate;

        return new ExchangeRate($from, $to, $conversionRate);
    }

    /**
     * Fetch all rates from the API (or return cached result).
     *
     * @return array<string, float>
     */
    private function fetchRates(): array
    {
        $cacheKey = 'exchange_rates_usd_base';

        $cacheItem = $this->cache->getItem($cacheKey);

        if ($cacheItem->isHit()) {
            return $cacheItem->get();
        }

        try {
            $response = $this->httpClient->request('GET', $this->baseUrl . '/latest.json', [
                'query' => [
                    'app_id' => $this->apiKey,
                    'base'   => self::BASE_CURRENCY,
                ],
                'timeout' => 10,
            ]);

            $data = $response->toArray();
        } catch (\Throwable $e) {
            throw new ExchangeRateUnavailableException(
                'Failed to fetch exchange rates from OpenExchangeRates: ' . $e->getMessage(),
                previous: $e
            );
        }

        if (!isset($data['rates']) || !is_array($data['rates'])) {
            throw new ExchangeRateUnavailableException(
                'Invalid response structure from OpenExchangeRates API.'
            );
        }

        $rates = $data['rates'];

        if ($this->cacheTtl > 0) {
            $cacheItem->set($rates);
            $cacheItem->expiresAfter($this->cacheTtl);
            $this->cache->save($cacheItem);
        }

        return $rates;
    }

    /**
     * @param array<string, float> $rates
     */
    private function extractRate(array $rates, Currency $currency): float
    {
        $code = $currency->getCode();

        // USD is the implicit base — its rate against itself is always 1
        if ($code === self::BASE_CURRENCY) {
            return 1.0;
        }

        if (!array_key_exists($code, $rates)) {
            throw new ExchangeRateUnavailableException(
                sprintf('Exchange rate for currency "%s" is not available.', $code)
            );
        }

        return (float) $rates[$code];
    }
}
