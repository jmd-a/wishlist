<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TrustedProxyTest extends WebTestCase
{
    public function testRequestIsSecureWhenProxyReceivedHttps(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/auth/me', server: ['HTTP_X_FORWARDED_PROTO' => 'https']);

        self::assertTrue($client->getRequest()->isSecure());
    }
}
