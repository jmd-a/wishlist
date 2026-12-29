<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\Request\RegisterUserRequest;
use App\Service\RegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    #[Route('/api/auth/register', methods: ['POST'])]
    public function register(
        #[MapRequestPayload] RegisterUserRequest $request,
        RegistrationService $registrationService,
    ): Response {
        $registrationService->register($request);

        return new Response(status: Response::HTTP_CREATED);
    }
}
