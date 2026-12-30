<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\Request\PersonalDateRequest;
use App\Dto\Response\PersonalDateResponse;
use App\Entity\PersonalDate;
use App\Entity\User;
use App\Repository\PersonalDateRepository;
use App\Service\PersonalDateService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/me/dates')]
final class PersonalDateController extends AbstractController
{
    public function __construct(private readonly PersonalDateRepository $personalDateRepository)
    {
    }

    #[Route('', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(array_map(
            PersonalDateResponse::fromPersonalDate(...),
            $this->personalDateRepository->findActiveByUser($user),
        ));
    }

    #[Route('', methods: ['POST'])]
    public function create(
        #[CurrentUser] User $user,
        #[MapRequestPayload] PersonalDateRequest $request,
        PersonalDateService $personalDateService,
    ): JsonResponse {
        $personalDate = $personalDateService->create($user, $request);

        return new JsonResponse(PersonalDateResponse::fromPersonalDate($personalDate), Response::HTTP_CREATED);
    }

    #[Route('/{uuid}', requirements: ['uuid' => Requirement::UUID_V7], methods: ['GET'])]
    public function show(#[CurrentUser] User $user, string $uuid): JsonResponse
    {
        return new JsonResponse(PersonalDateResponse::fromPersonalDate($this->findOwnedOr404($user, $uuid)));
    }

    #[Route('/{uuid}', requirements: ['uuid' => Requirement::UUID_V7], methods: ['PATCH'])]
    public function update(
        #[CurrentUser] User $user,
        string $uuid,
        #[MapRequestPayload] PersonalDateRequest $request,
        PersonalDateService $personalDateService,
    ): JsonResponse {
        $personalDate = $this->findOwnedOr404($user, $uuid);

        $personalDateService->edit($personalDate, $request);

        return new JsonResponse(PersonalDateResponse::fromPersonalDate($personalDate));
    }

    #[Route('/{uuid}', requirements: ['uuid' => Requirement::UUID_V7], methods: ['DELETE'])]
    public function delete(#[CurrentUser] User $user, string $uuid, PersonalDateService $personalDateService): Response
    {
        $personalDateService->delete($this->findOwnedOr404($user, $uuid));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    // A foreign date is indistinguishable from a missing one, so its existence is not revealed
    private function findOwnedOr404(User $user, string $uuid): PersonalDate
    {
        return $this->personalDateRepository->findActiveOwnedBy($user, Uuid::fromString($uuid))
            ?? throw new NotFoundHttpException();
    }
}
