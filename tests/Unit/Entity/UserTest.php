<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use App\Enum\Currency;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testNewUserHasNoIdUntilPersisted(): void
    {
        $user = $this->createUser();

        self::assertNull($user->getId());
    }

    public function testUserIdentifierIsUsername(): void
    {
        $user = $this->createUser();

        self::assertSame('john', $user->getUserIdentifier());
    }

    public function testPasswordIsPasswordHash(): void
    {
        $user = $this->createUser();

        self::assertSame('hashed-secret', $user->getPassword());
    }

    public function testNewUserIsNotAdmin(): void
    {
        $user = $this->createUser();

        self::assertFalse($user->isAdmin());
    }

    public function testGrantedUserIsAdmin(): void
    {
        $user = $this->createUser();

        $user->grantAdmin();

        self::assertTrue($user->isAdmin());
    }

    private function createUser(): User
    {
        return new User(
            'john',
            'hashed-secret',
            'John',
            null,
            new DateTimeImmutable('2000-01-01'),
            Currency::UAH,
        );
    }
}
