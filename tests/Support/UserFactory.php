<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\User;
use App\Enum\Currency;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class UserFactory
{
    public const string PASSWORD = 'secret123';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PasswordHasherFactoryInterface $passwordHasherFactory,
    ) {
    }

    public static function fromContainer(ContainerInterface $container): self
    {
        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasherFactory = $container->get(PasswordHasherFactoryInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        \assert($passwordHasherFactory instanceof PasswordHasherFactoryInterface);

        return new self($entityManager, $passwordHasherFactory);
    }

    public function createUser(string $username = 'john', bool $isAdmin = false): User
    {
        $user = new User(
            $username,
            $this->passwordHasherFactory->getPasswordHasher(User::class)->hash(self::PASSWORD),
            'John',
            'Smith',
            new DateTimeImmutable('2000-01-01'),
            Currency::UAH,
        );

        if ($isAdmin) {
            $user->grantAdmin();
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
