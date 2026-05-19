<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller;

use App\Interface\ExchangeRateProviderInterface;
use App\ValueObject\Currency;
use App\ValueObject\ExchangeRate;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Integration tests for POST /api/cart/checkout.
 *
 * We mock the ExchangeRateProviderInterface to avoid real HTTP calls,
 * but exercise the full Symfony request/response pipeline.
 */
final class CartControllerTest extends WebTestCase
{
    /**
     * Fixed rates for deterministic tests (all relative to USD base):
     *   EUR: 1 USD = 0.92 EUR  → 1 EUR = 1/0.92 USD
     *   JPY: 1 USD = 149.50 JPY
     *
     * Converting EUR → EUR: rate = 1
     * Converting USD → EUR: rate = 0.92
     * Converting EUR → JPY: rate = (149.50 / 0.92) ≈ 162.50
     */
    private function mockExchangeRates(): void
    {
        $client = static::getClient();

        $rates = [
            'USD' => ['EUR' => 0.92,    'JPY' => 149.50, 'USD' => 1.0],
            'EUR' => ['USD' => 1/0.92,  'JPY' => 149.50/0.92, 'EUR' => 1.0],
            'JPY' => ['USD' => 1/149.50,'EUR' => 0.92/149.50, 'JPY' => 1.0],
        ];

        $provider = $this->createMock(ExchangeRateProviderInterface::class);
        $provider->method('getRate')
            ->willReturnCallback(function (Currency $from, Currency $to) use ($rates): ExchangeRate {
                $rate = $rates[$from->getCode()][$to->getCode()] ?? null;
                if ($rate === null) {
                    throw new \RuntimeException("No test rate for {$from}/{$to}");
                }
                return new ExchangeRate($from, $to, $rate);
            });

        $client->getContainer()->set(ExchangeRateProviderInterface::class, $provider);
    }

    public function testCheckoutWithMixedCurrencies(): void
    {
        $client = static::createClient();
        $this->mockExchangeRates();

        // Item 42: EUR 49.99 × 1 = EUR 49.99 (no conversion)
        // Item 55: USD 12 × 3 = USD 36 → EUR (36 × 0.92) = EUR 33.12
        // Total: EUR 49.99 + EUR 33.12 = EUR 83.11
        $payload = [
            'items' => [
                '42' => ['currency' => 'EUR', 'price' => 49.99, 'quantity' => 1],
                '55' => ['currency' => 'USD', 'price' => 12,    'quantity' => 3],
            ],
            'checkoutCurrency' => 'EUR',
        ];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $response = $client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('checkoutPrice', $data);
        $this->assertArrayHasKey('checkoutCurrency', $data);
        $this->assertSame('EUR', $data['checkoutCurrency']);

        // Expected: 49.99 + 36 * 0.92 = 49.99 + 33.12 = 83.11
        $this->assertSame(83.11, $data['checkoutPrice']);
    }

    public function testCheckoutWithJpyOutput(): void
    {
        $client = static::createClient();
        $this->mockExchangeRates();

        // EUR 100 → JPY: 100 × (149.50/0.92) ≈ 16250.0
        $payload = [
            'items' => [
                '1' => ['currency' => 'EUR', 'price' => 100.0, 'quantity' => 1],
            ],
            'checkoutCurrency' => 'JPY',
        ];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $response = $client->getResponse();
        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $data = json_decode($response->getContent(), true);
        $this->assertSame('JPY', $data['checkoutCurrency']);
        $this->assertIsFloat($data['checkoutPrice']);
        $this->assertGreaterThan(0, $data['checkoutPrice']);
    }

    public function testCheckoutSameCurrency(): void
    {
        $client = static::createClient();
        $this->mockExchangeRates();

        $payload = [
            'items' => [
                '1' => ['currency' => 'USD', 'price' => 50.0, 'quantity' => 2],
                '2' => ['currency' => 'USD', 'price' => 9.99,  'quantity' => 1],
            ],
            'checkoutCurrency' => 'USD',
        ];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame(109.99, $data['checkoutPrice']);
        $this->assertSame('USD', $data['checkoutCurrency']);
    }

    public function testReturns400ForMissingItems(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['checkoutCurrency' => 'EUR']));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $client->getResponse()->getStatusCode());
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
        $this->assertArrayHasKey('message', $data);
    }

    public function testReturns400ForMissingCheckoutCurrency(): void
    {
        $client = static::createClient();

        $payload = [
            'items' => ['1' => ['currency' => 'EUR', 'price' => 10.0, 'quantity' => 1]],
        ];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $client->getResponse()->getStatusCode());
    }

    public function testReturns400ForUnsupportedCurrency(): void
    {
        $client = static::createClient();

        $payload = [
            'items' => ['1' => ['currency' => 'XYZ', 'price' => 10.0, 'quantity' => 1]],
            'checkoutCurrency' => 'EUR',
        ];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $client->getResponse()->getStatusCode());
    }

    public function testReturns400ForInvalidJson(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], 'not-valid-json{{{');

        $this->assertSame(Response::HTTP_BAD_REQUEST, $client->getResponse()->getStatusCode());
    }

    public function testReturns400ForEmptyItems(): void
    {
        $client = static::createClient();

        $payload = ['items' => [], 'checkoutCurrency' => 'EUR'];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $this->assertSame(Response::HTTP_BAD_REQUEST, $client->getResponse()->getStatusCode());
    }

    public function testResponseIsJsonContentType(): void
    {
        $client = static::createClient();
        $this->mockExchangeRates();

        $payload = [
            'items' => ['1' => ['currency' => 'EUR', 'price' => 10.0, 'quantity' => 1]],
            'checkoutCurrency' => 'EUR',
        ];

        $client->request('POST', '/api/cart/checkout', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode($payload));

        $this->assertStringContainsString(
            'application/json',
            $client->getResponse()->headers->get('Content-Type')
        );
    }
}
