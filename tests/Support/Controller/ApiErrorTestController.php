<?php

declare(strict_types=1);

namespace App\Tests\Support\Controller;

use App\Tests\Support\Dto\ApiErrorTestRequest;
use App\Tests\Support\Exception\TestStateConflict;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[Route('/api/test-errors')]
final class ApiErrorTestController extends AbstractController
{
    // Throws what the security firewall throws once authentication is in place
    #[Route('/unauthorized', methods: ['GET'])]
    public function unauthorized(): never
    {
        throw new HttpException(401);
    }

    #[Route('/forbidden', methods: ['GET'])]
    public function forbidden(): never
    {
        throw new AccessDeniedHttpException();
    }

    #[Route('/not-found', methods: ['GET'])]
    public function notFound(): never
    {
        throw new NotFoundHttpException();
    }

    #[Route('/conflict', methods: ['GET'])]
    public function conflict(): never
    {
        throw new TestStateConflict();
    }

    #[Route('/rate-limited', methods: ['GET'])]
    public function rateLimited(): never
    {
        throw new TooManyRequestsHttpException(60);
    }

    #[Route('/validation', methods: ['POST'])]
    public function validation(#[MapRequestPayload] ApiErrorTestRequest $request): Response
    {
        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/validation-failed', methods: ['GET'])]
    public function validationFailed(): never
    {
        $violation = new ConstraintViolation('', null, [], null, 'title', null, null, 'unknown-constraint-code');

        throw new ValidationFailedException(null, new ConstraintViolationList([$violation]));
    }

    // Same shape the payload resolver throws when there is no payload to validate
    #[Route('/validation-empty', methods: ['GET'])]
    public function validationEmpty(): never
    {
        throw new HttpException(422);
    }

    #[Route('/bad-request', methods: ['GET'])]
    public function badRequest(): never
    {
        throw new BadRequestHttpException();
    }

    #[Route('/server-error', methods: ['GET'])]
    public function serverError(): never
    {
        throw new RuntimeException();
    }
}
