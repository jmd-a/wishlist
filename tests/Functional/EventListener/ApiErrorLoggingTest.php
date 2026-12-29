<?php

declare(strict_types=1);

namespace App\Tests\Functional\EventListener;

use App\Tests\Support\UserFactory;
use Monolog\Handler\TestHandler;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiErrorLoggingTest extends WebTestCase
{
    public function testStateConflictIsLoggedAsError(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/conflict');

        $logHandler = self::getContainer()->get('monolog.handler.test');
        self::assertInstanceOf(TestHandler::class, $logHandler);
        self::assertTrue($logHandler->hasErrorThatContains('TestStateConflict'));
    }

    public function testValidationFailureIsLoggedAsError(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::fromContainer(self::getContainer())->createUser(), 'api');

        $client->request('GET', '/api/test-errors/validation-failed');

        $logHandler = self::getContainer()->get('monolog.handler.test');
        self::assertInstanceOf(TestHandler::class, $logHandler);
        self::assertTrue($logHandler->hasErrorThatContains('ValidationFailedException'));
    }
}
