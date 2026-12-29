<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\Response\CurrentUserResponse;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AuthController extends AbstractController
{
    // json_login handles credentials before this action; it is reached only after a successful login
    #[Route('/api/auth/login', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function login(): Response
    {
        return new Response();
    }

    #[Route('/api/auth/me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(CurrentUserResponse::fromUser($user));
    }
}
