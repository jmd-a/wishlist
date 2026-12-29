<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use App\Tests\Support\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LogoutTest extends WebTestCase
{
    public function testLogoutWithSessionReturnsNoContent(): void
    {
        $client = self::createClient();
        $user = UserFactory::fromContainer(self::getContainer())->createUser();
        $client->loginUser($user, 'api');

        $client->request('POST', '/api/auth/logout');

        self::assertResponseStatusCodeSame(204);
    }

    public function testLogoutEndsSession(): void
    {
        $client = self::createClient();
        $user = UserFactory::fromContainer(self::getContainer())->createUser();
        $client->loginUser($user, 'api');
        $client->request('POST', '/api/auth/logout');

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testLogoutWithoutSessionRedirectsToHomePage(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/auth/logout');

        self::assertResponseStatusCodeSame(302);
        self::assertResponseHeaderSame('Location', '/');
    }
}
