<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use App\Tests\Support\LoginAttempts;
use App\Tests\Support\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LoginThrottlingTest extends WebTestCase
{
    protected function setUp(): void
    {
        LoginAttempts::forget(self::getContainer());
        self::ensureKernelShutdown();
    }

    public function testLoginAfterFiveFailedAttemptsReturnsTooManyRequests(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();
        $this->failToLogin($client, 5);

        $this->login($client, UserFactory::PASSWORD);

        self::assertResponseStatusCodeSame(429);
        self::assertSame('{"code":"rate_limited"}', $client->getResponse()->getContent());
    }

    public function testSuccessfulLoginResetsFailedAttempts(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();
        $this->failToLogin($client, 4);
        $this->login($client, UserFactory::PASSWORD);

        $this->failToLogin($client, 1);

        self::assertResponseStatusCodeSame(401);
    }

    public function testLoginAttemptsAreCountedPerClientAddressBehindProxy(): void
    {
        $client = self::createClient();
        $client->setServerParameter('HTTP_X_FORWARDED_FOR', '203.0.113.1');
        $this->failToLogin($client, 6);
        $client->setServerParameter('HTTP_X_FORWARDED_FOR', '203.0.113.2');

        $this->login($client, UserFactory::PASSWORD);

        self::assertResponseStatusCodeSame(401);
    }

    private function failToLogin(KernelBrowser $client, int $times): void
    {
        for ($i = 0; $i < $times; ++$i) {
            $this->login($client, 'wrong-password');
        }
    }

    private function login(KernelBrowser $client, string $password): void
    {
        $client->jsonRequest('POST', '/api/auth/login', ['username' => 'john', 'password' => $password]);
    }
}
