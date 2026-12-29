<?php

declare(strict_types=1);

namespace App\Tests\Functional\EventListener;

use App\Tests\Support\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiErrorResponseTest extends WebTestCase
{
    public function testUnauthorizedApiRequestReturnsUnauthorizedCode(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/test-errors/unauthorized');

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testForbiddenApiRequestReturnsForbiddenCode(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/forbidden');

        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"forbidden"}', $client->getResponse()->getContent());
    }

    public function testMissingApiResourceReturnsNotFoundCode(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/not-found');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"not_found"}', $client->getResponse()->getContent());
    }

    public function testUnknownApiRouteReturnsNotFoundCode(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/does-not-exist');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"not_found"}', $client->getResponse()->getContent());
    }

    public function testStateConflictReturnsConflictCode(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/conflict');

        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"conflict"}', $client->getResponse()->getContent());
    }

    public function testRateLimitedApiRequestReturnsRateLimitedCode(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/rate-limited');

        self::assertResponseStatusCodeSame(429);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"rate_limited"}', $client->getResponse()->getContent());
    }

    public function testRateLimitedResponseKeepsRetryAfterHeader(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/rate-limited');

        self::assertResponseHeaderSame('Retry-After', '60');
    }
}
