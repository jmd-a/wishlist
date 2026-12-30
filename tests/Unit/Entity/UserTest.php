<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use App\Enum\Currency;
use App\Enum\Locale;
use App\Enum\OwnOccasionsPreference;
use App\Enum\Theme;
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

    public function testNewUserHasPrivateBirthday(): void
    {
        $user = $this->createUser();

        self::assertFalse($user->isBirthdayPublic());
    }

    public function testNewUserIsNotifiedAboutAllOwnOccasions(): void
    {
        $user = $this->createUser();

        self::assertSame(OwnOccasionsPreference::All, $user->getOwnOccasionsPreference());
    }

    public function testNewUserHasNoLocaleUntilChosen(): void
    {
        $user = $this->createUser();

        self::assertNull($user->getLocale());
    }

    public function testNewUserUsesSystemTheme(): void
    {
        $user = $this->createUser();

        self::assertSame(Theme::System, $user->getTheme());
    }

    public function testChangedUsernameBecomesUserIdentifier(): void
    {
        $user = $this->createUser();

        $user->changeUsername('jane');

        self::assertSame('jane', $user->getUserIdentifier());
    }

    public function testChangedPasswordHashBecomesPassword(): void
    {
        $user = $this->createUser();

        $user->changePassword('new-hash');

        self::assertSame('new-hash', $user->getPassword());
    }

    public function testEditedProfileReplacesNamesBirthDateAndBirthdayVisibility(): void
    {
        $user = $this->createUser();

        $user->editProfile('Jane', 'Doe', new DateTimeImmutable('1995-05-05'), true);

        self::assertSame('Jane', $user->getFirstName());
        self::assertSame('Doe', $user->getLastName());
        self::assertSame('1995-05-05', $user->getBirthDate()->format('Y-m-d'));
        self::assertTrue($user->isBirthdayPublic());
    }

    // Doctrine compares dates by identity, so a new object with the same date would look like a change
    public function testEditingProfileWithEqualBirthDateKeepsStoredDate(): void
    {
        $user = $this->createUser();
        $storedBirthDate = $user->getBirthDate();

        $user->editProfile('John', null, new DateTimeImmutable('2000-01-01'), false);

        self::assertSame($storedBirthDate, $user->getBirthDate());
    }

    public function testChangedPreferencesReplaceCurrencyLocaleThemeAndOccasionsPreference(): void
    {
        $user = $this->createUser();

        $user->changePreferences(Currency::EUR, Locale::En, Theme::Dark, OwnOccasionsPreference::None);

        self::assertSame(Currency::EUR, $user->getDisplayCurrency());
        self::assertSame(Locale::En, $user->getLocale());
        self::assertSame(Theme::Dark, $user->getTheme());
        self::assertSame(OwnOccasionsPreference::None, $user->getOwnOccasionsPreference());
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
