<?php

declare(strict_types=1);

namespace App\Tests\Integration\Service;

use App\Dto\Request\UpdateProfileRequest;
use App\Entity\User;
use App\Enum\Currency;
use App\Service\ProfileService;
use App\Validator\UniqueUsername;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ProfileServiceTest extends KernelTestCase
{
    public function testConcurrentlyTakenUsernameIsReportedAsValidationFailure(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $profileService = $container->get(ProfileService::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        self::assertInstanceOf(ProfileService::class, $profileService);

        $entityManager->persist(new User('jane', 'hash', 'Existing', null, new DateTimeImmutable('1990-01-01'), Currency::USD));
        $user = new User('john', 'hash', 'John', null, new DateTimeImmutable('2000-01-01'), Currency::UAH);
        $entityManager->persist($user);
        $entityManager->flush();

        $exception = $this->updateExpectingFailure($profileService, $user, new UpdateProfileRequest(username: 'jane'));

        $violation = $exception->getViolations()->get(0);
        self::assertSame('username', $violation->getPropertyPath());
        self::assertSame(UniqueUsername::IS_TAKEN_ERROR, $violation->getCode());
    }

    private function updateExpectingFailure(
        ProfileService $profileService,
        User $user,
        UpdateProfileRequest $request,
    ): ValidationFailedException {
        try {
            $profileService->updateProfile($user, $request);
        } catch (ValidationFailedException $exception) {
            return $exception;
        }

        self::fail('Profile update was expected to fail');
    }
}
