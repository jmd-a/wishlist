<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Dto\Response\ErrorResponse;
use App\Dto\Response\ValidationErrorResponse;
use App\Enum\ErrorCode;
use App\Exception\StateConflict;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Throwable;

// Priority -1: after the security firewall (1) and error logging (0), before the default renderer (-128).
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -1)]
final class ExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        if (!$this->isApiRequest($event->getRequest())) {
            return;
        }

        $throwable = $event->getThrowable();
        $statusCode = $this->resolveStatusCode($throwable);
        $errorCode = ErrorCode::tryFromHttpStatus($statusCode);

        // 400, 405, 500 and other statuses stay standard Symfony responses
        if (null === $errorCode) {
            return;
        }

        $body = ErrorCode::ValidationFailed === $errorCode
            ? ValidationErrorResponse::fromViolations($this->findViolations($throwable))
            : new ErrorResponse($errorCode);

        // Headers such as Retry-After must reach the client
        $headers = $throwable instanceof HttpExceptionInterface ? $throwable->getHeaders() : [];

        $event->setResponse(new JsonResponse($body, $statusCode, $headers));
    }

    private function isApiRequest(Request $request): bool
    {
        $path = $request->getPathInfo();

        return '/api' === $path || str_starts_with($path, '/api/');
    }

    private function resolveStatusCode(Throwable $throwable): int
    {
        return match (true) {
            $throwable instanceof StateConflict => 409,
            $throwable instanceof ValidationFailedException => 422,
            $throwable instanceof HttpExceptionInterface => $throwable->getStatusCode(),
            default => 500,
        };
    }

    private function findViolations(Throwable $throwable): ?ConstraintViolationListInterface
    {
        $validationFailure = $throwable instanceof ValidationFailedException
            ? $throwable
            : $throwable->getPrevious();

        return $validationFailure instanceof ValidationFailedException
            ? $validationFailure->getViolations()
            : null;
    }
}
