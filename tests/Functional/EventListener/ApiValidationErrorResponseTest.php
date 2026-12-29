<?php

declare(strict_types=1);

namespace App\Tests\Functional\EventListener;

use App\Tests\Support\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiValidationErrorResponseTest extends WebTestCase
{
    public function testBlankTitleReturnsNotBlankViolation(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->jsonRequest('POST', '/api/test-errors/validation', ['title' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"title","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testAllPayloadViolationsAreReturned(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->jsonRequest('POST', '/api/test-errors/validation', [
            'title' => '',
            'items' => [['title' => '']],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":['
            .'{"field":"title","code":"not_blank"},'
            .'{"field":"items[0].title","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testWrongFieldTypeReturnsInvalidViolation(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->jsonRequest('POST', '/api/test-errors/validation', ['title' => 123]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"title","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testEmptyPayloadReturnsEmptyViolations(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/validation-empty');

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame('{"code":"validation_failed","violations":[]}', $client->getResponse()->getContent());
    }

    public function testUnknownConstraintCodeReturnsInvalidViolation(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/validation-failed');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"title","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }
}
