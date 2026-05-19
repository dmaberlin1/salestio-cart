# Salestio Cart Price Calculator

A Symfony 7 microservice that calculates the total value of a shopping cart, converting all items to a single checkout currency using live exchange rates.

---

## Table of Contents

- [Quick Start](#quick-start)
- [API Reference](#api-reference)
- [Architecture](#architecture)
- [Running Tests](#running-tests)
- [Configuration](#configuration)
- [LLM Prompt & Implementation Path](#llm-prompt--implementation-path)
- [Possible Issues & Improvements](#possible-issues--improvements)

---

## Quick Start

### Prerequisites

- Docker ≥ 24
- Docker Compose v2
- A free API key from [openexchangerates.org](https://openexchangerates.org/signup/free)

### 1. Clone and configure

```bash
git clone <repo-url> salestio-cart
cd salestio-cart

# Copy env and set your API key
cp .env .env.local
# Edit .env.local and set OPEN_EXCHANGE_RATES_API_KEY=your_real_key
```

### 2. Build and start

```bash
make build
make up
```

Or without Make:

```bash
docker compose build
docker compose up -d
```

### 3. Verify the service is running

```bash
curl -s http://localhost:8080/api/cart/checkout \
  -H "Content-Type: application/json" \
  -d '{
    "items": {
      "42": {"currency": "EUR", "price": 49.99, "quantity": 1},
      "55": {"currency": "USD", "price": 12, "quantity": 3}
    },
    "checkoutCurrency": "EUR"
  }' | python3 -m json.tool
```

Expected (values will vary with live rates):

```json
{
    "checkoutPrice": 82.18,
    "checkoutCurrency": "EUR"
}
```

---

## API Reference

### `POST /api/cart/checkout`

Calculate the total cart value in a specified currency.

#### Request

```
Content-Type: application/json
```

```json
{
  "items": {
    "<item_id>": {
      "currency": "EUR",
      "price": 49.99,
      "quantity": 1
    },
    "<item_id>": {
      "currency": "USD",
      "price": 12,
      "quantity": 3
    }
  },
  "checkoutCurrency": "EUR"
}
```

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `items` | object | ✅ | Key-value map of item IDs to item data |
| `items[*].currency` | string | ✅ | ISO 4217 currency code (e.g. `USD`, `EUR`, `JPY`) |
| `items[*].price` | number | ✅ | Unit price, must be ≥ 0 |
| `items[*].quantity` | integer | ✅ | Quantity, must be ≥ 1 |
| `checkoutCurrency` | string | ✅ | Target currency for the total |

#### Responses

**200 OK** — Success

```json
{
  "checkoutPrice": 82.18,
  "checkoutCurrency": "EUR"
}
```

**400 Bad Request** — Validation error

```json
{
  "error": "Bad Request",
  "message": "Currency \"XYZ\" is not supported."
}
```

**503 Service Unavailable** — Exchange rate API unreachable

```json
{
  "error": "Service Unavailable",
  "message": "Failed to fetch exchange rates from OpenExchangeRates: ..."
}
```

#### Supported currencies

USD, EUR, JPY, GBP, AUD, CAD, CHF, CNY, SEK, NZD, MXN, SGD, HKD, NOK, KRW, TRY, RUB, INR, BRL, ZAR, PLN, DKK, CZK, HUF, UAH, AED, SAR, THB, IDR, MYR, PHP, PKR

---

## Architecture

```
src/
├── Controller/
│   └── CartController.php          # POST /api/cart/checkout
├── DTO/
│   ├── CartItem.php                # Single cart item (id, price, quantity)
│   ├── CartRequest.php             # Full request payload
│   └── CartResponse.php           # Serializable response
├── EventListener/
│   └── ExceptionListener.php       # Global JSON error handler
├── Exception/
│   └── CartException.php           # Exception hierarchy
├── Interface/
│   ├── CartCalculatorInterface.php
│   ├── CurrencyConverterInterface.php
│   └── ExchangeRateProviderInterface.php
├── Service/
│   ├── Cart/
│   │   └── CartCalculator.php      # Core business logic
│   └── Currency/
│       ├── CurrencyConverter.php   # Delegates to rate provider
│       └── OpenExchangeRatesClient.php  # HTTP + caching
└── ValueObject/
    ├── Currency.php                # Validated ISO 4217 code
    ├── ExchangeRate.php            # Rate between two currencies
    └── Money.php                   # Amount + currency, immutable
```

### Design decisions

**Value Objects** — `Currency`, `Money`, `ExchangeRate` are immutable. Invalid state cannot be constructed. This eliminates a whole class of runtime bugs.

**Interface-driven** — `CartCalculator` only knows about `CurrencyConverterInterface`. `CurrencyConverter` only knows about `ExchangeRateProviderInterface`. This makes swapping providers (e.g., for tests) trivial.

**Rate chaining via USD base** — The OpenExchangeRates free tier only provides rates relative to USD. To convert EUR → JPY we compute `(JPY/USD) / (EUR/USD)`. This is mathematically correct and avoids needing a paid plan.

**Caching** — Exchange rates are cached in the Symfony filesystem cache for `EXCHANGE_RATES_CACHE_TTL` seconds (default 1 hour). This protects against API quota exhaustion under load.

---

## Running Tests

```bash
# All tests
make test

# Unit tests only
make test-unit

# Integration tests only
make test-integration
```

Or directly:

```bash
docker compose exec app php vendor/bin/phpunit --colors=always
docker compose exec app php vendor/bin/phpunit --testsuite Unit
docker compose exec app php vendor/bin/phpunit --testsuite Integration
```

### Test strategy

| Layer | What is tested | Mocked |
|-------|---------------|--------|
| **Unit — ValueObject** | Currency validation, Money arithmetic, rounding | Nothing |
| **Unit — DTO** | CartItem parsing, CartRequest building, validation | Nothing |
| **Unit — CartCalculator** | Summation logic, multi-item accumulation | `CurrencyConverterInterface` |
| **Unit — CurrencyConverter** | Delegation to provider, same-currency skip | `ExchangeRateProviderInterface` |
| **Integration — CartController** | Full HTTP pipeline, JSON parsing, error handling | `ExchangeRateProviderInterface` |

Integration tests use `WebTestCase` and replace `ExchangeRateProviderInterface` in the container with a mock — so **no real API calls are made during tests**.

---

## Configuration

| Variable | Default | Description |
|----------|---------|-------------|
| `OPEN_EXCHANGE_RATES_API_KEY` | *(required)* | Your API key from openexchangerates.org |
| `OPEN_EXCHANGE_RATES_BASE_URL` | `https://openexchangerates.org/api` | API base URL |
| `EXCHANGE_RATES_CACHE_TTL` | `3600` | Cache TTL in seconds. Set to `0` to disable. |
| `APP_ENV` | `dev` | `dev` / `prod` / `test` |
| `APP_PORT` | `8080` | Host port to expose via nginx |

---

## LLM Prompt & Implementation Path

### Prompt used

> "I need to build a Symfony 7 REST API endpoint that accepts a JSON cart payload containing items with mixed currencies and quantities, fetches live exchange rates from openexchangerates.org, and returns the total cart value in the requested checkout currency rounded to 2 decimal places.
>
> Requirements: PHP 8.2+, Symfony 7, OOP with Value Objects, interface-driven design (dependency inversion), caching for exchange rates, full Docker setup, unit tests (mocked dependencies) and integration tests (full HTTP pipeline with mocked HTTP client). No database needed. Handle errors gracefully with JSON responses."

### Implementation path

1. **Domain modelling first** — Identified the core concepts: `Currency`, `Money`, `ExchangeRate`, `CartItem`, `CartRequest`, `CartResponse`. Made them immutable Value Objects / DTOs.

2. **Interfaces before implementations** — Defined `ExchangeRateProviderInterface`, `CurrencyConverterInterface`, `CartCalculatorInterface`. This allowed writing tests before any real HTTP calls.

3. **Business logic** — `CartCalculator` is pure: takes a request, delegates conversion, sums totals. No I/O, easily testable.

4. **Infrastructure layer** — `OpenExchangeRatesClient` implements `ExchangeRateProviderInterface`. Contains all HTTP and caching concerns. The free-tier USD base is handled by rate chaining.

5. **Controller & error handling** — Thin controller, global `ExceptionListener` converts all domain exceptions to appropriate HTTP status codes with JSON bodies.

6. **Tests** — Unit tests cover all ValueObjects, DTOs and services in isolation. Integration tests cover the full HTTP pipeline without real external calls.

7. **Docker** — PHP-FPM + Nginx setup. `Makefile` wraps common commands.

---

## Possible Issues & Improvements

### Issues in the specification

1. **Float precision** — Using floating-point arithmetic for money calculations can introduce rounding errors (e.g., `0.1 + 0.2 ≠ 0.3`). For production use, integer-based arithmetic (storing amounts in minor currency units — cents) or a library like `moneyphp/money` with BCMath is strongly recommended.

2. **Race conditions in rounding** — The spec says "rounded to 2 decimal places" but doesn't specify *when* to round. Rounding each line item before summing vs rounding the total gives different results. This implementation rounds only at serialization time (the total), which is the standard accounting approach.

3. **Rate volatility** — Exchange rates change continuously. Two users adding to their cart at slightly different times may see different totals. The spec doesn't address this — a "rate locked at checkout start" mechanism might be needed.

4. **No authentication** — The endpoint is public. In production it should be protected (API key, JWT, etc.).

5. **Currency list is fixed** — The supported currencies list is hardcoded. If openexchangerates adds a new currency, the application needs a code change.

### Possible improvements

- **Redis cache** instead of filesystem for multi-instance deployments (horizontal scaling).
- **Rate locking** — store the exchange rates used in the response, so the caller can audit the calculation.
- **Webhooks / rate push** — instead of polling on every request, subscribe to rate change events.
- **BCMath / integer arithmetic** — eliminates float precision issues entirely.
- **OpenAPI / Swagger** — auto-generated documentation with NelmioApiDocBundle.
- **Rate limiting** — prevent API abuse.
- **Health check endpoint** — `GET /api/health` to verify exchange rate connectivity.
- **Structured logging** — log each request with calculated total and rates used for auditability.
