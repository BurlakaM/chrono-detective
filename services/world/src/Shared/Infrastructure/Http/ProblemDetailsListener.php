<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

/** Усі помилки API у форматі application/problem+json. */
#[AsEventListener]
final readonly class ProblemDetailsListener
{
    public function __construct(
        private ExceptionStatusMap $statuses,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        if ($error instanceof HandlerFailedException) {
            $error = $error->getPrevious() ?? $error;
        }

        $status = $error instanceof HttpExceptionInterface
            ? $error->getStatusCode()
            : $this->statuses->statusFor($error);

        if ($status === null) {
            $this->logger->error('Unhandled exception.', ['exception' => $error]);
            $status = Response::HTTP_INTERNAL_SERVER_ERROR;
        }

        $event->setResponse(new JsonResponse(
            [
                'title' => Response::$statusTexts[$status] ?? 'Error',
                'status' => $status,
                // Внутрішні деталі назовні не віддаємо.
                'detail' => $status < 500 ? $error->getMessage() : null,
            ],
            $status,
            ['Content-Type' => 'application/problem+json'],
        ));
    }
}
