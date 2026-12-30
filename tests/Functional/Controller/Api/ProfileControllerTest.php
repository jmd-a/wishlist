<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Api;

use App\Entity\User;
use App\Enum\Currency;
use App\Enum\Locale;
use App\Enum\OwnOccasionsPreference;
use App\Enum\Theme;
use App\Repository\UserRepository;
use App\Tests\Support\LoginAttempts;
use App\Tests\Support\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class ProfileControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    protected function setUp(): void
    {
        LoginAttempts::forget(self::getContainer());
        self::ensureKernelShutdown();
    }

    public function testUpdatedProfileIsReturnedInCurrentUserFormat(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, [
            'username' => 'jane',
            'firstName' => 'Jane',
            'lastName' => 'Doe',
            'birthDate' => '1995-05-05',
            'isBirthdayPublic' => true,
            'displayCurrency' => 'EUR',
            'locale' => 'en',
            'theme' => 'dark',
            'ownOccasionsPreference' => 'public_only',
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(
            '{"username":"jane","firstName":"Jane","lastName":"Doe","birthDate":"1995-05-05","displayCurrency":"EUR",'
            .'"isBirthdayPublic":true,"ownOccasionsPreference":"public_only","locale":"en","theme":"dark"}',
            $client->getResponse()->getContent(),
        );
    }

    public function testUpdatedProfileIsStored(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, [
            'username' => 'jane',
            'firstName' => 'Jane',
            'lastName' => 'Doe',
            'birthDate' => '1995-05-05',
            'isBirthdayPublic' => true,
            'displayCurrency' => 'EUR',
            'locale' => 'en',
            'theme' => 'dark',
            'ownOccasionsPreference' => 'none',
        ]);

        $user = $this->findUser('jane');
        self::assertNotNull($user);
        self::assertSame('Jane', $user->getFirstName());
        self::assertSame('Doe', $user->getLastName());
        self::assertSame('1995-05-05', $user->getBirthDate()->format('Y-m-d'));
        self::assertTrue($user->isBirthdayPublic());
        self::assertSame(Currency::EUR, $user->getDisplayCurrency());
        self::assertSame(Locale::En, $user->getLocale());
        self::assertSame(Theme::Dark, $user->getTheme());
        self::assertSame(OwnOccasionsPreference::None, $user->getOwnOccasionsPreference());
    }

    public function testOmittedFieldsStayUnchanged(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['theme' => 'light']);

        self::assertSame(
            '{"username":"john","firstName":"John","lastName":"Smith","birthDate":"2000-01-01","displayCurrency":"UAH",'
            .'"isBirthdayPublic":false,"ownOccasionsPreference":"all","locale":null,"theme":"light"}',
            $client->getResponse()->getContent(),
        );
    }

    public function testEmptyJsonObjectChangesNothing(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, []);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('John', $this->findUser('john')?->getFirstName());
    }

    public function testRequestWithoutBodyChangesNothing(): void
    {
        $client = $this->createLoggedInClient();

        $client->request('PATCH', '/api/me');

        self::assertResponseStatusCodeSame(200);
        self::assertSame('John', $this->findUser('john')?->getFirstName());
    }

    public function testProfileUpdateRefreshesUpdatedAt(): void
    {
        self::mockTime('2026-06-01 10:00:00 UTC');
        $client = $this->createLoggedInClient();
        self::mockTime('2026-06-01 11:00:00 UTC');

        $this->updateProfile($client, ['firstName' => 'Jane']);

        self::assertSame(strtotime('2026-06-01 11:00:00 UTC'), $this->findUser('john')?->getUpdatedAt()->getTimestamp());
    }

    public function testProfileUpdateWithSameValuesKeepsUpdatedAt(): void
    {
        self::mockTime('2026-06-01 10:00:00 UTC');
        $client = $this->createLoggedInClient();
        self::mockTime('2026-06-01 11:00:00 UTC');

        $this->updateProfile($client, [
            'username' => 'john',
            'firstName' => 'John',
            'lastName' => 'Smith',
            'birthDate' => '2000-01-01',
            'isBirthdayPublic' => false,
            'displayCurrency' => 'UAH',
            'theme' => 'system',
            'ownOccasionsPreference' => 'all',
        ]);

        self::assertSame(strtotime('2026-06-01 10:00:00 UTC'), $this->findUser('john')?->getUpdatedAt()->getTimestamp());
    }

    public function testEmptyProfileUpdateKeepsUpdatedAt(): void
    {
        self::mockTime('2026-06-01 10:00:00 UTC');
        $client = $this->createLoggedInClient();
        self::mockTime('2026-06-01 11:00:00 UTC');

        $this->updateProfile($client, []);

        self::assertSame(strtotime('2026-06-01 10:00:00 UTC'), $this->findUser('john')?->getUpdatedAt()->getTimestamp());
    }

    public function testPasswordChangeRefreshesUpdatedAt(): void
    {
        self::mockTime('2026-06-01 10:00:00 UTC');
        $client = $this->createLoggedInClient();
        self::mockTime('2026-06-01 11:00:00 UTC');

        $this->changePassword($client, UserFactory::PASSWORD, 'new-secret123');

        self::assertSame(strtotime('2026-06-01 11:00:00 UTC'), $this->findUser('john')?->getUpdatedAt()->getTimestamp());
    }

    public function testChangedUsernameIsLowercased(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['username' => 'Jane']);

        self::assertResponseStatusCodeSame(200);
        self::assertNotNull($this->findUser('jane'));
    }

    public function testTakenUsernameIsRejected(): void
    {
        $client = $this->createLoggedInClient();
        UserFactory::fromContainer(self::getContainer())->createUser('jane');

        $this->updateProfile($client, ['username' => 'jane']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"username","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testOwnUsernameIsAccepted(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['username' => 'john']);

        self::assertResponseStatusCodeSame(200);
        self::assertNotNull($this->findUser('john'));
    }

    public function testOldUsernameCanBeRegisteredByAnotherUser(): void
    {
        $client = $this->createLoggedInClient();
        $this->updateProfile($client, ['username' => 'jane']);
        self::ensureKernelShutdown();
        $newClient = self::createClient();

        $newClient->jsonRequest('POST', '/api/auth/register', [
            'username' => 'john',
            'password' => 'secret123',
            'firstName' => 'Other',
            'birthDate' => '2000-01-01',
            'displayCurrency' => 'UAH',
        ]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testUserStaysAuthenticatedAfterUsernameChange(): void
    {
        $client = $this->createLoggedInClient();
        $this->updateProfile($client, ['username' => 'jane']);

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(200);
        self::assertStringContainsString('"username":"jane"', (string) $client->getResponse()->getContent());
    }

    #[DataProvider('invalidUsernames')]
    public function testInvalidUsernameIsRejected(string $username): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['username' => $username]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'username');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidUsernames(): iterable
    {
        yield 'too short' => ['jo'];
        yield 'space' => ['jane doe'];
        yield 'cyrillic' => ['джейн'];
    }

    public function testEmptyFirstNameIsRejectedAsNotBlank(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['firstName' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"firstName","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testEmptyLastNameClearsLastName(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['lastName' => '']);

        self::assertResponseStatusCodeSame(200);
        self::assertNull($this->findUser('john')?->getLastName());
    }

    public function testBirthDateCannotBeInFuture(): void
    {
        self::mockTime('2026-06-15 12:00:00 UTC');
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['birthDate' => '2026-06-16']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'birthDate');
    }

    public function testMalformedBirthDateIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['birthDate' => '05.05.1995']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'birthDate');
    }

    #[DataProvider('invalidEnumValues')]
    public function testUnknownEnumValueIsRejected(string $field, string $value): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, [$field => $value]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, $field);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidEnumValues(): iterable
    {
        yield 'theme' => ['theme', 'blue'];
        yield 'locale' => ['locale', 'de'];
        yield 'own occasions preference' => ['ownOccasionsPreference', 'X'];
        yield 'display currency' => ['displayCurrency', 'XYZ'];
    }

    public function testAdminFlagInPayloadIsIgnored(): void
    {
        $client = $this->createLoggedInClient();

        $this->updateProfile($client, ['isAdmin' => true]);

        self::assertResponseStatusCodeSame(200);
        self::assertFalse($this->findUser('john')?->isAdmin());
    }

    public function testUpdatingProfileWithoutSessionReturnsUnauthorized(): void
    {
        $client = self::createClient();

        $this->updateProfile($client, ['theme' => 'dark']);

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testPasswordChangeReturnsOk(): void
    {
        $client = $this->createLoggedInClient();

        $this->changePassword($client, UserFactory::PASSWORD, 'new-secret123');

        self::assertResponseStatusCodeSame(200);
        self::assertSame('', $client->getResponse()->getContent());
    }

    public function testNewPasswordCanBeUsedToLogIn(): void
    {
        $client = $this->createLoggedInClient();
        $this->changePassword($client, UserFactory::PASSWORD, 'new-secret123');
        self::ensureKernelShutdown();
        $newClient = self::createClient();

        $newClient->jsonRequest('POST', '/api/auth/login', ['username' => 'john', 'password' => 'new-secret123']);

        self::assertResponseStatusCodeSame(200);
    }

    public function testOldPasswordCannotBeUsedToLogIn(): void
    {
        $client = $this->createLoggedInClient();
        $this->changePassword($client, UserFactory::PASSWORD, 'new-secret123');
        self::ensureKernelShutdown();
        $newClient = self::createClient();

        $newClient->jsonRequest('POST', '/api/auth/login', ['username' => 'john', 'password' => UserFactory::PASSWORD]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUserStaysAuthenticatedAfterPasswordChange(): void
    {
        $client = $this->createLoggedInClient();
        $this->changePassword($client, UserFactory::PASSWORD, 'new-secret123');

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(200);
    }

    public function testWrongCurrentPasswordIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->changePassword($client, 'wrong-password', 'new-secret123');

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"currentPassword","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testUserStaysAuthenticatedAfterWrongCurrentPassword(): void
    {
        $client = $this->createLoggedInClient();
        $this->changePassword($client, 'wrong-password', 'new-secret123');

        $client->request('GET', '/api/auth/me');

        self::assertResponseStatusCodeSame(200);
    }

    public function testMissingCurrentPasswordIsRejectedAsNotBlank(): void
    {
        $client = $this->createLoggedInClient();

        $client->jsonRequest('PUT', '/api/me/password', ['newPassword' => 'new-secret123']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"currentPassword","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testNewPasswordShorterThan8CharactersIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->changePassword($client, UserFactory::PASSWORD, 'short12');

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'newPassword');
    }

    public function testChangingPasswordWithoutSessionReturnsUnauthorized(): void
    {
        $client = self::createClient();

        $this->changePassword($client, UserFactory::PASSWORD, 'new-secret123');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    private function createLoggedInClient(): KernelBrowser
    {
        $client = self::createClient();
        $user = UserFactory::fromContainer(self::getContainer())->createUser();
        $client->loginUser($user, 'api');

        return $client;
    }

    /**
     * @param array<string, string|bool|null> $payload
     */
    private function updateProfile(KernelBrowser $client, array $payload): void
    {
        $client->jsonRequest('PATCH', '/api/me', $payload);
    }

    private function changePassword(KernelBrowser $client, string $currentPassword, string $newPassword): void
    {
        $client->jsonRequest('PUT', '/api/me/password', [
            'currentPassword' => $currentPassword,
            'newPassword' => $newPassword,
        ]);
    }

    private static function assertViolationOnField(KernelBrowser $client, string $field): void
    {
        self::assertStringContainsString(
            '"field":"'.$field.'"',
            (string) $client->getResponse()->getContent(),
        );
    }

    private function findUser(string $username): ?User
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();
        $userRepository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $userRepository);

        return $userRepository->findOneBy(['username' => $username]);
    }
}
