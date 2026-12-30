<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Api;

use App\Entity\User;
use App\Enum\Currency;
use App\Repository\UserRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

final class RegistrationControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    public function testValidRegistrationReturnsCreatedWithEmptyBody(): void
    {
        $client = self::createClient();

        $this->register($client, []);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('', $client->getResponse()->getContent());
    }

    public function testRegistrationSetsHttpOnlySessionCookie(): void
    {
        $client = self::createClient();

        $this->register($client, []);

        $sessionName = $client->getRequest()->getSession()->getName();
        $cookie = $client->getResponse()->headers->getCookies()[0];
        self::assertSame($sessionName, $cookie->getName());
        self::assertTrue($cookie->isHttpOnly());
    }

    public function testRegisteredUserIsAuthenticated(): void
    {
        $client = self::createClient();

        $this->register($client, []);

        $token = unserialize($client->getRequest()->getSession()->get('_security_api'));
        self::assertInstanceOf(TokenInterface::class, $token);
        self::assertSame('john', $token->getUserIdentifier());
    }

    public function testRegistrationStoresUserWithHashedPassword(): void
    {
        $client = self::createClient();

        $this->register($client, []);

        $user = $this->findUser('john');
        self::assertNotNull($user);
        self::assertNotSame('secret123', $user->getPassword());
        self::assertSame('John', $user->getFirstName());
        self::assertSame('2000-01-01', $user->getBirthDate()->format('Y-m-d'));
        self::assertSame(Currency::UAH, $user->getDisplayCurrency());
    }

    public function testRegisteredUserRecordsCreationTimeFromClock(): void
    {
        self::mockTime('2026-06-01 10:00:00 UTC');
        $client = self::createClient();

        $this->register($client, []);

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();
        $user = $this->findUser('john');
        self::assertNotNull($user);
        self::assertSame(strtotime('2026-06-01 10:00:00 UTC'), $user->getCreatedAt()->getTimestamp());
        self::assertSame(strtotime('2026-06-01 10:00:00 UTC'), $user->getUpdatedAt()->getTimestamp());
    }

    public function testUsernameIsLowercased(): void
    {
        $client = self::createClient();

        $this->register($client, ['username' => 'John']);

        self::assertResponseStatusCodeSame(201);
        self::assertNotNull($this->findUser('john'));
    }

    public function testTakenUsernameIsRejected(): void
    {
        $client = self::createClient();
        $this->createExistingUser('john');

        $this->register($client, []);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"username","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testTakenUsernameInDifferentCaseIsRejected(): void
    {
        $client = self::createClient();
        $this->createExistingUser('john');

        $this->register($client, ['username' => 'JOHN']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'username');
    }

    public function testUsernameShorterThan3CharactersIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['username' => 'jo']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'username');
    }

    public function testUsernameLongerThan255CharactersIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['username' => str_repeat('a', 256)]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'username');
    }

    #[DataProvider('invalidUsernames')]
    public function testUsernameWithInvalidCharactersIsRejected(string $username): void
    {
        $client = self::createClient();

        $this->register($client, ['username' => $username]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'username');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidUsernames(): iterable
    {
        yield 'space' => ['john doe'];
        yield 'cyrillic' => ['джон'];
        yield 'exclamation mark' => ['john!'];
    }

    public function testPasswordShorterThan8CharactersIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['password' => 'short12']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'password');
    }

    public function testPasswordLongerThan4096CharactersIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['password' => str_repeat('a', 4097)]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'password');
    }

    public function testBirthDateCannotBeInFuture(): void
    {
        self::mockTime('2026-06-15 12:00:00 UTC');
        $client = self::createClient();

        $this->register($client, ['birthDate' => '2026-06-16']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'birthDate');
    }

    public function testBirthDateTodayIsAccepted(): void
    {
        // 23:30 UTC is already the next day in Kyiv
        self::mockTime('2026-06-15 23:30:00 UTC');
        $client = self::createClient();

        $this->register($client, ['birthDate' => '2026-06-16']);

        self::assertResponseStatusCodeSame(201);
    }

    public function testUnknownDisplayCurrencyIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['displayCurrency' => 'GBP']);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'displayCurrency');
    }

    public function testMissingDisplayCurrencyIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['displayCurrency' => null]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'displayCurrency');
    }

    public function testMissingFirstNameIsRejectedAsNotBlank(): void
    {
        $client = self::createClient();

        $this->register($client, ['firstName' => null]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"firstName","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testEmptyFirstNameIsRejectedAsNotBlank(): void
    {
        $client = self::createClient();

        $this->register($client, ['firstName' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"firstName","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testMissingLastNameIsStoredAsNull(): void
    {
        $client = self::createClient();

        $this->register($client, []);

        self::assertResponseStatusCodeSame(201);
        self::assertNull($this->findUser('john')?->getLastName());
    }

    public function testEmptyLastNameIsStoredAsNull(): void
    {
        $client = self::createClient();

        $this->register($client, ['lastName' => '']);

        self::assertResponseStatusCodeSame(201);
        self::assertNull($this->findUser('john')?->getLastName());
    }

    public function testLastNameIsStored(): void
    {
        $client = self::createClient();

        $this->register($client, ['lastName' => 'Doe']);

        self::assertSame('Doe', $this->findUser('john')?->getLastName());
    }

    public function testLastNameLongerThan255CharactersIsRejected(): void
    {
        $client = self::createClient();

        $this->register($client, ['lastName' => str_repeat('a', 256)]);

        self::assertResponseStatusCodeSame(422);
        self::assertViolationOnField($client, 'lastName');
    }

    public function testEmptyPayloadReturnsViolationsForRequiredFields(): void
    {
        $client = self::createClient();

        $client->jsonRequest('POST', '/api/auth/register', []);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":['
            .'{"field":"username","code":"not_blank"},'
            .'{"field":"password","code":"not_blank"},'
            .'{"field":"firstName","code":"not_blank"},'
            .'{"field":"birthDate","code":"not_blank"},'
            .'{"field":"displayCurrency","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    /**
     * @param array<string, string|null> $overrides
     */
    private function register(KernelBrowser $client, array $overrides): void
    {
        $client->jsonRequest('POST', '/api/auth/register', array_merge([
            'username' => 'john',
            'password' => 'secret123',
            'firstName' => 'John',
            'birthDate' => '2000-01-01',
            'displayCurrency' => 'UAH',
        ], $overrides));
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
        $userRepository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $userRepository);

        return $userRepository->findOneBy(['username' => $username]);
    }

    private function createExistingUser(string $username): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->persist(new User(
            $username,
            'hashed-secret',
            'Existing',
            null,
            new DateTimeImmutable('1990-01-01'),
            Currency::USD,
        ));
        $entityManager->flush();
    }
}
