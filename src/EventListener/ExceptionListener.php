<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Exception\CartException;
use App\Exception\ExchangeRateUnavailableException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Converts exceptions into structured JSON error responses.
 * Handles both application-specific and generic HTTP exceptions.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        [$status, $message] = match (true) {
            $exception instanceof \JsonException
                => [Response::HTTP_BAD_REQUEST, 'Invalid JSON: ' . $exception->getMessage()],

            $exception instanceof ExchangeRateUnavailableException
                => [Response::HTTP_SERVICE_UNAVAILABLE, $exception->getMessage()],

            $exception instanceof CartException
                => [Response::HTTP_BAD_REQUEST, $exception->getMessage()],

            $exception instanceof HttpExceptionInterface
                => [$exception->getStatusCode(), $exception->getMessage()],

            default
                => [Response::HTTP_INTERNAL_SERVER_ERROR, 'An unexpected error occurred.'],
        };

        $event->setResponse(new JsonResponse([
            'error'   => Response::$statusTexts[$status] ?? 'Error',
            'message' => $message,
        ], $status));
    }
}
