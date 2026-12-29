<?php

declare(strict_types=1);

namespace App\Tests\Functional\EventListener;

use App\Tests\Support\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StandardErrorResponseTest extends WebTestCase
{
    public function testBadRequestOnApiKeepsStandardResponse(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/bad-request');

        self::assertResponseStatusCodeSame(400);
        self::assertResponseHeaderNotSame('Content-Type', 'application/json');
    }

    public function testMethodNotAllowedOnApiKeepsStandardResponse(): void
    {
        $client = self::createClient();

        $client->request('PUT', '/api/test-errors/validation');

        self::assertResponseStatusCodeSame(405);
        self::assertResponseHeaderNotSame('Content-Type', 'application/json');
    }

    public function testServerErrorOnApiKeepsStandardResponse(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/server-error');

        self::assertResponseStatusCodeSame(500);
        self::assertResponseHeaderNotSame('Content-Type', 'application/json');
    }

    public function testMissingAdminPageKeepsStandardResponse(): void
    {
        $client = self::createClient();

        $client->request('GET', '/admin/does-not-exist');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderNotSame('Content-Type', 'application/json');
    }

    public function testMissingNonApiPageKeepsStandardResponse(): void
    {
        $client = self::createClient();

        $client->request('GET', '/does-not-exist');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderNotSame('Content-Type', 'application/json');
    }
}
