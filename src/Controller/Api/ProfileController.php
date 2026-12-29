<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\Request\ChangePasswordRequest;
use App\Dto\Request\UpdateProfileRequest;
use App\Dto\Response\CurrentUserResponse;
use App\Entity\User;
use App\Service\ProfileService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ProfileController extends AbstractController
{
    // The default makes a request without a body a no-op instead of a validation error
    #[Route('/api/me', methods: ['PATCH'])]
    public function update(
        #[CurrentUser] User $user,
        ProfileService $profileService,
        #[MapRequestPayload] UpdateProfileRequest $request = new UpdateProfileRequest(),
    ): JsonResponse {
        $profileService->updateProfile($user, $request);

        return new JsonResponse(CurrentUserResponse::fromUser($user));
    }

    #[Route('/api/me/password', methods: ['PUT'])]
    public function changePassword(
        #[CurrentUser] User $user,
        #[MapRequestPayload] ChangePasswordRequest $request,
        ProfileService $profileService,
    ): Response {
        \assert(null !== $request->newPassword);

        $profileService->changePassword($user, $request->newPassword);

        return new Response();
    }
}
