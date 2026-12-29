<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Api;

use App\Tests\Support\LoginAttempts;
use App\Tests\Support\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        LoginAttempts::forget(self::getContainer());
        self::ensureKernelShutdown();
    }

    public function testValidLoginReturnsOkWithEmptyBody(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();

        $this->login($client, 'john', UserFactory::PASSWORD);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('', $client->getResponse()->getContent());
    }

    public function testLoginSetsHttpOnlySessionCookie(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();

        $this->login($client, 'john', UserFactory::PASSWORD);

        $sessionName = $client->getRequest()->getSession()->getName();
        $cookie = $client->getResponse()->headers->getCookies()[0];
        self::assertSame($sessionName, $cookie->getName());
        self::assertTrue($cookie->isHttpOnly());
    }

    public function testLoggedInUserCanAccessCurrentUser(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();
        $this->login($client, 'john', UserFactory::PASSWORD);

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(200);
    }

    public function testLoginWithWrongPasswordReturnsUnauthorized(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();

        $this->login($client, 'john', 'wrong-password');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testLoginOfUnknownUserReturnsUnauthorized(): void
    {
        $client = self::createClient();

        $this->login($client, 'nobody', UserFactory::PASSWORD);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testLoginWithoutJsonContentTypeReturnsUnauthorized(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser();

        $client->request('POST', '/api/auth/login', ['username' => 'john', 'password' => UserFactory::PASSWORD]);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testLoginWithMalformedJsonReturnsBadRequest(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/auth/login', server: ['CONTENT_TYPE' => 'application/json'], content: '{broken');

        self::assertResponseStatusCodeSame(400);
    }

    public function testAdminLoginRedirectsToAdminLogin(): void
    {
        $client = self::createClient();
        UserFactory::fromContainer(self::getContainer())->createUser('admin', true);

        $this->login($client, 'admin', UserFactory::PASSWORD);

        self::assertResponseStatusCodeSame(302);
        self::assertResponseHeaderSame('Location', '/admin/login');
    }

    public function testCurrentUserReturnsOwnProfile(): void
    {
        $client = self::createClient();
        $user = UserFactory::fromContainer(self::getContainer())->createUser();
        $client->loginUser($user, 'api');

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(200);
        self::assertSame(
            '{"username":"john","firstName":"John","lastName":"Smith","birthDate":"2000-01-01","displayCurrency":"UAH",'
            .'"isBirthdayPublic":false,"ownOccasionsPreference":"all","locale":null,"theme":"system"}',
            $client->getResponse()->getContent(),
        );
    }

    public function testCurrentUserWithoutSessionReturnsUnauthorized(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testAdminSessionRedirectsToAdminLogin(): void
    {
        $client = self::createClient();
        $admin = UserFactory::fromContainer(self::getContainer())->createUser('admin', true);
        $client->loginUser($admin, 'api');

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(302);
        self::assertResponseHeaderSame('Location', '/admin/login');
    }

    private function login(KernelBrowser $client, string $username, string $password): void
    {
        $client->jsonRequest('POST', '/api/auth/login', ['username' => $username, 'password' => $password]);
    }
}
