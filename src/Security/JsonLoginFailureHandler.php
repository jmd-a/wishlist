<?php

declare(strict_types=1);

namespace App\Security;

use App\Dto\Response\ErrorResponse;
use App\Enum\ErrorCode;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

final class JsonLoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if ($exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return new JsonResponse(new ErrorResponse(ErrorCode::RateLimited), Response::HTTP_TOO_MANY_REQUESTS);
        }

        return new JsonResponse(new ErrorResponse(ErrorCode::Unauthorized), Response::HTTP_UNAUTHORIZED);
    }
}
