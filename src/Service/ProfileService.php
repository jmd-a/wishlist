<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\UpdateProfileRequest;
use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class ProfileService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {
    }

    public function updateProfile(User $user, UpdateProfileRequest $request): void
    {
        if (null !== $request->username) {
            $user->changeUsername($request->username);
        }

        $user->editProfile(
            $request->firstName ?? $user->getFirstName(),
            $this->resolveLastName($user, $request),
            $request->birthDate ?? $user->getBirthDate(),
            $request->isBirthdayPublic ?? $user->isBirthdayPublic(),
        );
        $user->changePreferences(
            $request->displayCurrency ?? $user->getDisplayCurrency(),
            $request->locale ?? $user->getLocale(),
            $request->theme ?? $user->getTheme(),
            $request->ownOccasionsPreference ?? $user->getOwnOccasionsPreference(),
        );

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Another user took the username between validation and update
            throw UsernameTakenFailure::create($request, $request->username);
        }
    }

    public function changePassword(User $user, string $newPassword): void
    {
        $user->changePassword($this->passwordHasherFactory->getPasswordHasher(User::class)->hash($newPassword));
        $this->entityManager->flush();
    }

    private function resolveLastName(User $user, UpdateProfileRequest $request): ?string
    {
        if (null === $request->lastName) {
            return $user->getLastName();
        }

        return '' === $request->lastName ? null : $request->lastName;
    }
}
