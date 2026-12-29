<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\RegisterUserRequest;
use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class RegistrationService
{
    private const string FIREWALL_NAME = 'api';
    private const string AUTHENTICATOR_NAME = 'json_login';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
        private Security $security,
    ) {
    }

    public function register(RegisterUserRequest $request): User
    {
        // The request is validated before it reaches the service
        \assert(
            null !== $request->username
            && null !== $request->password
            && null !== $request->firstName
            && null !== $request->birthDate
            && null !== $request->displayCurrency,
        );

        $user = new User(
            $request->username,
            $this->passwordHasherFactory->getPasswordHasher(User::class)->hash($request->password),
            $request->firstName,
            $request->lastName,
            $request->birthDate,
            $request->displayCurrency,
        );

        $this->persist($user, $request);
        $this->security->login($user, self::AUTHENTICATOR_NAME, self::FIREWALL_NAME);

        return $user;
    }

    private function persist(User $user, RegisterUserRequest $request): void
    {
        $this->entityManager->persist($user);

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            // Another registration took the username between validation and insert
            throw UsernameTakenFailure::create($request, $request->username);
        }
    }
}
