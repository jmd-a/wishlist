<?php

declare(strict_types=1);

namespace App\Tests\Integration\Service;

use App\Dto\Request\RegisterUserRequest;
use App\Entity\User;
use App\Enum\Currency;
use App\Service\RegistrationService;
use App\Validator\UniqueUsername;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class RegistrationServiceTest extends KernelTestCase
{
    public function testConcurrentlyTakenUsernameIsReportedAsValidationFailure(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $requestStack = $container->get(RequestStack::class);
        $entityManager = $container->get(EntityManagerInterface::class);
        $registrationService = $container->get(RegistrationService::class);
        self::assertInstanceOf(RequestStack::class, $requestStack);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        self::assertInstanceOf(RegistrationService::class, $registrationService);

        $requestStack->push(new Request());
        $entityManager->persist(new User('john', 'hash', 'Existing', null, new DateTimeImmutable('1990-01-01'), Currency::USD));
        $entityManager->flush();
        $entityManager->clear();
        $request = new RegisterUserRequest('john', 'secret123', 'John', null, new DateTimeImmutable('2000-01-01'), Currency::UAH);

        $exception = $this->registerExpectingFailure($registrationService, $request);

        $violation = $exception->getViolations()->get(0);
        self::assertSame('username', $violation->getPropertyPath());
        self::assertSame(UniqueUsername::IS_TAKEN_ERROR, $violation->getCode());
    }

    private function registerExpectingFailure(
        RegistrationService $registrationService,
        RegisterUserRequest $request,
    ): ValidationFailedException {
        try {
            $registrationService->register($request);
        } catch (ValidationFailedException $exception) {
            return $exception;
        }

        self::fail('Registration was expected to fail');
    }
}
