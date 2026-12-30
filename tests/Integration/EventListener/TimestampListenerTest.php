<?php

declare(strict_types=1);

namespace App\Tests\Integration\EventListener;

use App\Entity\MonthDay;
use App\Entity\PersonalDate;
use App\Entity\User;
use App\Enum\Currency;
use App\Enum\OwnOccasionsPreference;
use App\Enum\Theme;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class TimestampListenerTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private const string CREATED_AT = '2026-06-01 10:00:00 UTC';
    private const string LATER = '2026-06-01 11:00:00 UTC';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
    }

    public function testPersistedEntityRecordsCreationAndUpdateTime(): void
    {
        self::mockTime(self::CREATED_AT);

        $user = $this->persistUser();

        $storedUser = $this->reload($user);
        self::assertSame(strtotime(self::CREATED_AT), $storedUser->getCreatedAt()->getTimestamp());
        self::assertSame(strtotime(self::CREATED_AT), $storedUser->getUpdatedAt()->getTimestamp());
    }

    public function testChangedEntityRefreshesUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $user = $this->persistUser();
        self::mockTime(self::LATER);

        $user->changeUsername('jane');
        $this->entityManager->flush();

        self::assertSame(strtotime(self::LATER), $this->reload($user)->getUpdatedAt()->getTimestamp());
    }

    public function testUpdateKeepsCreationTime(): void
    {
        self::mockTime(self::CREATED_AT);
        $user = $this->persistUser();
        self::mockTime(self::LATER);

        $user->changeUsername('jane');
        $this->entityManager->flush();

        self::assertSame(strtotime(self::CREATED_AT), $this->reload($user)->getCreatedAt()->getTimestamp());
    }

    public function testChangedBirthDateRefreshesUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $user = $this->persistUser();
        self::mockTime(self::LATER);

        $user->editProfile('John', null, new DateTimeImmutable('1999-12-31'), false);
        $this->entityManager->flush();

        self::assertSame(strtotime(self::LATER), $this->reload($user)->getUpdatedAt()->getTimestamp());
    }

    public function testSoftDeletionRefreshesUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $personalDate = $this->persistPersonalDate();
        self::mockTime(self::LATER);

        $personalDate->delete(new DateTimeImmutable(self::LATER));
        $this->entityManager->flush();

        self::assertSame(strtotime(self::LATER), $this->reload($personalDate)->getUpdatedAt()->getTimestamp());
    }

    public function testFlushWithoutChangesKeepsUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $user = $this->persistUser();
        self::mockTime(self::LATER);

        $this->entityManager->flush();

        self::assertSame(strtotime(self::CREATED_AT), $this->reload($user)->getUpdatedAt()->getTimestamp());
    }

    public function testEqualBirthDateInNewObjectKeepsUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $user = $this->persistUser();
        self::mockTime(self::LATER);

        $user->editProfile('John', null, new DateTimeImmutable('2000-01-01'), false);
        $this->entityManager->flush();

        self::assertSame(strtotime(self::CREATED_AT), $this->reload($user)->getUpdatedAt()->getTimestamp());
    }

    public function testEqualValuesKeepUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $user = $this->persistUser();
        self::mockTime(self::LATER);

        $user->changeUsername('john');
        $user->changePreferences(Currency::UAH, null, Theme::System, OwnOccasionsPreference::All);
        $this->entityManager->flush();

        self::assertSame(strtotime(self::CREATED_AT), $this->reload($user)->getUpdatedAt()->getTimestamp());
    }

    public function testEqualMonthDayInNewObjectKeepsUpdatedAt(): void
    {
        self::mockTime(self::CREATED_AT);
        $personalDate = $this->persistPersonalDate();
        self::mockTime(self::LATER);

        $personalDate->editDetails('Anniversary', new MonthDay(9, 13), null, false);
        $this->entityManager->flush();

        self::assertSame(strtotime(self::CREATED_AT), $this->reload($personalDate)->getUpdatedAt()->getTimestamp());
    }

    private function persistUser(): User
    {
        $user = new User('john', 'hash', 'John', null, new DateTimeImmutable('2000-01-01'), Currency::UAH);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function persistPersonalDate(): PersonalDate
    {
        $user = $this->persistUser();
        $personalDate = new PersonalDate($user, 'Anniversary', new MonthDay(9, 13), null, false);
        $this->entityManager->persist($personalDate);
        $this->entityManager->flush();

        return $personalDate;
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function reload(object $entity): object
    {
        $identifier = $this->entityManager->getUnitOfWork()->getSingleIdentifierValue($entity);
        $this->entityManager->clear();
        $reloaded = $this->entityManager->find($entity::class, $identifier);
        self::assertNotNull($reloaded);

        return $reloaded;
    }
}
