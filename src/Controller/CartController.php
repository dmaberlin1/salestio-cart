<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CartRequest;
use App\Exception\CartException;
use App\Exception\ExchangeRateUnavailableException;
use App\Interface\CartCalculatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Handles cart checkout price calculation requests.
 */
#[Route('/api', format: 'json')]
final class CartController extends AbstractController
{
    public function __construct(
        private readonly CartCalculatorInterface $cartCalculator,
    ) {
    }

    /**
     * POST /api/cart/checkout
     *
     * Accepts a JSON payload with cart items and desired checkout currency,
     * returns the total price converted to that currency.
     *
     * Request body:
     * {
     *   "items": {
     *     "42": { "currency": "EUR", "price": 49.99, "quantity": 1 },
     *     "55": { "currency": "USD", "price": 12, "quantity": 3 }
     *   },
     *   "checkoutCurrency": "EUR"
     * }
     *
     * Success response (200):
     * { "checkoutPrice": 82.18, "checkoutCurrency": "EUR" }
     *
     * Error response (400):
     * { "error": "Validation failed", "message": "..." }
     */
    #[Route('/cart/checkout', name: 'cart_checkout', methods: ['POST'])]
    public function checkout(Request $request): JsonResponse
    {
        // Parse JSON body
        $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($payload)) {
            return $this->errorResponse('Request body must be a valid JSON object.', Response::HTTP_BAD_REQUEST);
        }

        // Build and validate the request DTO
        $cartRequest = CartRequest::fromArray($payload);

        // Calculate and return
        $cartResponse = $this->cartCalculator->calculate($cartRequest);

        return $this->successJson($cartResponse->toArray());
    }

    /**
     * JSON response that preserves float zero-fractions (e.g. 16250.0 stays 16250.0, not 16250).
     * Encoding options must be set before data to prevent intermediate json_decode losing float type.
     */
    private function successJson(array $data): JsonResponse
    {
        $response = new JsonResponse(null, Response::HTTP_OK);
        $response->setEncodingOptions($response->getEncodingOptions() | \JSON_PRESERVE_ZERO_FRACTION);
        $response->setData($data);
        return $response;
    }

    private function errorResponse(string $message, int $status): JsonResponse
    {
        return $this->json([
            'error'   => Response::$statusTexts[$status] ?? 'Error',
            'message' => $message,
        ], $status);
    }
}
