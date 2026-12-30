<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Api;

use App\Entity\MonthDay;
use App\Entity\PersonalDate;
use App\Entity\User;
use App\Repository\PersonalDateRepository;
use App\Tests\Support\LoginAttempts;
use App\Tests\Support\PersonalDateFactory;
use App\Tests\Support\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Uid\Uuid;

final class PersonalDateControllerTest extends WebTestCase
{
    use ClockSensitiveTrait;

    private User $owner;

    protected function setUp(): void
    {
        LoginAttempts::forget(self::getContainer());
        self::ensureKernelShutdown();
    }

    public function testGuestCannotListDates(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/me/dates');

        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"code":"unauthorized"}', $client->getResponse()->getContent());
    }

    public function testForeignDateIsNotFound(): void
    {
        $client = $this->createLoggedInClient();
        $foreignDate = $this->createForeignDate();

        $client->request('GET', $this->datePath($foreignDate));

        self::assertResponseStatusCodeSame(404);
        self::assertSame('{"code":"not_found"}', $client->getResponse()->getContent());
    }

    public function testForeignDateCannotBeUpdated(): void
    {
        $client = $this->createLoggedInClient();
        $foreignDate = $this->createForeignDate();

        $this->sendDate($client, 'PATCH', $this->datePath($foreignDate), ['title' => 'Hacked', 'month' => 1, 'day' => 1]);

        self::assertResponseStatusCodeSame(404);
        self::assertSame('Anniversary', $this->findDate($foreignDate->getUuid())?->getTitle());
    }

    public function testForeignDateCannotBeDeleted(): void
    {
        $client = $this->createLoggedInClient();
        $foreignDate = $this->createForeignDate();

        $client->request('DELETE', $this->datePath($foreignDate));

        self::assertResponseStatusCodeSame(404);
        self::assertNull($this->findDate($foreignDate->getUuid())?->getDeletedAt());
    }

    public function testUnknownDateIsNotFound(): void
    {
        $client = $this->createLoggedInClient();

        $client->request('GET', '/api/me/dates/'.Uuid::v7()->toRfc4122());

        self::assertResponseStatusCodeSame(404);
    }

    public function testListContainsOnlyOwnDates(): void
    {
        $client = $this->createLoggedInClient();
        $ownDate = $this->factory()->createPersonalDate($this->owner, 'Own');
        $this->createForeignDate();

        $client->request('GET', '/api/me/dates');

        self::assertResponseStatusCodeSame(200);
        self::assertSame([$ownDate->getUuid()->toRfc4122()], $this->listedUuids($client));
    }

    public function testListDoesNotContainDeletedDates(): void
    {
        $client = $this->createLoggedInClient();
        $this->factory()->createPersonalDate($this->owner, 'Deleted', isDeleted: true);

        $client->request('GET', '/api/me/dates');

        self::assertSame('[]', $client->getResponse()->getContent());
    }

    public function testListIsOrderedByMonthAndDay(): void
    {
        $client = $this->createLoggedInClient();
        $december = $this->factory()->createPersonalDate($this->owner, 'December', new MonthDay(12, 1));
        $marchLate = $this->factory()->createPersonalDate($this->owner, 'March late', new MonthDay(3, 20));
        $marchEarly = $this->factory()->createPersonalDate($this->owner, 'March early', new MonthDay(3, 5));

        $client->request('GET', '/api/me/dates');

        self::assertSame(
            [$marchEarly->getUuid()->toRfc4122(), $marchLate->getUuid()->toRfc4122(), $december->getUuid()->toRfc4122()],
            $this->listedUuids($client),
        );
    }

    public function testOwnDateIsReturned(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner, 'Anniversary', new MonthDay(9, 13), 2015, true);

        $client->request('GET', $this->datePath($date));

        self::assertResponseStatusCodeSame(200);
        self::assertSame(
            '{"uuid":"'.$date->getUuid()->toRfc4122().'","title":"Anniversary","month":9,"day":13,"year":2015,"isPublic":true}',
            $client->getResponse()->getContent(),
        );
    }

    public function testDeletedDateIsNotFound(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner, isDeleted: true);

        $client->request('GET', $this->datePath($date));

        self::assertResponseStatusCodeSame(404);
    }

    public function testCreatedDateIsReturned(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', [
            'title' => 'Anniversary',
            'month' => 9,
            'day' => 13,
            'year' => 2015,
            'isPublic' => true,
        ]);

        self::assertResponseStatusCodeSame(201);
        $storedDate = $this->findOnlyDate();
        self::assertSame(
            '{"uuid":"'.$storedDate->getUuid()->toRfc4122().'","title":"Anniversary","month":9,"day":13,"year":2015,"isPublic":true}',
            $client->getResponse()->getContent(),
        );
    }

    public function testCreatedDateBelongsToCurrentUser(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 9, 'day' => 13]);

        self::assertSame($this->owner->getId(), $this->findOnlyDate()->getUser()->getId());
    }

    public function testCreatedDateIsPrivateByDefault(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 9, 'day' => 13]);

        self::assertFalse($this->findOnlyDate()->isPublic());
    }

    public function testDateWithoutYearIsCreated(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 9, 'day' => 13]);

        self::assertResponseStatusCodeSame(201);
        self::assertNull($this->findOnlyDate()->getYear());
    }

    public function testUpdatedDateIsReturned(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner);

        $this->sendDate($client, 'PATCH', $this->datePath($date), [
            'title' => 'Graduation',
            'month' => 6,
            'day' => 30,
            'year' => 2010,
            'isPublic' => true,
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(
            '{"uuid":"'.$date->getUuid()->toRfc4122().'","title":"Graduation","month":6,"day":30,"year":2010,"isPublic":true}',
            $client->getResponse()->getContent(),
        );
    }

    public function testUpdateWithoutYearClearsYear(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner, year: 2015);

        $this->sendDate($client, 'PATCH', $this->datePath($date), ['title' => 'Anniversary', 'month' => 9, 'day' => 13]);

        self::assertNull($this->findDate($date->getUuid())?->getYear());
    }

    public function testUpdateWithSameValuesKeepsUpdatedAt(): void
    {
        self::mockTime('2026-06-01 10:00:00 UTC');
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner, 'Anniversary', new MonthDay(9, 13), 2015, false);
        self::mockTime('2026-06-01 11:00:00 UTC');

        $this->sendDate($client, 'PATCH', $this->datePath($date), [
            'title' => 'Anniversary',
            'month' => 9,
            'day' => 13,
            'year' => 2015,
            'isPublic' => false,
        ]);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(
            strtotime('2026-06-01 10:00:00 UTC'),
            $this->findDate($date->getUuid())?->getUpdatedAt()->getTimestamp(),
        );
    }

    public function testDeletedDateCannotBeUpdated(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner, isDeleted: true);

        $this->sendDate($client, 'PATCH', $this->datePath($date), ['title' => 'Anniversary', 'month' => 9, 'day' => 13]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testDeletedDateIsNoLongerListed(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner);

        $client->request('DELETE', $this->datePath($date));
        $client->request('GET', '/api/me/dates');

        self::assertSame('[]', $client->getResponse()->getContent());
    }

    public function testDeletionReturnsNoContent(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner);

        $client->request('DELETE', $this->datePath($date));

        self::assertResponseStatusCodeSame(204);
        self::assertSame('', $client->getResponse()->getContent());
    }

    public function testDeletedDateIsKeptInDatabase(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner);

        $client->request('DELETE', $this->datePath($date));

        self::assertNotNull($this->findDate($date->getUuid())?->getDeletedAt());
    }

    public function testDeletedDateCannotBeDeletedAgain(): void
    {
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner, isDeleted: true);

        $client->request('DELETE', $this->datePath($date));

        self::assertResponseStatusCodeSame(404);
    }

    public function testBlankTitleIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => '', 'month' => 9, 'day' => 13]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"title","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testTooLongTitleIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => str_repeat('a', 256), 'month' => 9, 'day' => 13]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"title","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    #[DataProvider('impossibleMonthDays')]
    public function testImpossibleMonthDayIsRejected(int $month, int $day): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => $month, 'day' => $day]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"day","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function impossibleMonthDays(): iterable
    {
        yield '31 April' => [4, 31];
        yield '31 June' => [6, 31];
        yield '31 September' => [9, 31];
        yield '31 November' => [11, 31];
        yield '32 April' => [4, 32];
    }

    public function testMonthOutOfRangeIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 13, 'day' => 1]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"month","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testMissingMonthIsRejectedAsNotBlank(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'day' => 1]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"month","code":"not_blank"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testFutureFullDateIsRejected(): void
    {
        self::mockTime('2026-06-15 12:00:00 UTC');
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 6, 'day' => 16, 'year' => 2026]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"year","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    public function testFutureYearIsRejected(): void
    {
        self::mockTime('2026-06-15 12:00:00 UTC');
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 1, 'day' => 1, 'year' => 2027]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testTodayInKyivIsAccepted(): void
    {
        self::mockTime('2026-06-01 22:30:00 UTC');
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 6, 'day' => 2, 'year' => 2026]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testFebruary29InPastNonLeapYearIsAccepted(): void
    {
        self::mockTime('2026-06-15 12:00:00 UTC');
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 2, 'day' => 29, 'year' => 2023]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testFebruary29IsNotInFutureOnFebruary28OfNonLeapYear(): void
    {
        self::mockTime('2026-02-28 12:00:00 UTC');
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 2, 'day' => 29, 'year' => 2026]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testFutureFullDateIsRejectedOnUpdate(): void
    {
        self::mockTime('2026-06-15 12:00:00 UTC');
        $client = $this->createLoggedInClient();
        $date = $this->factory()->createPersonalDate($this->owner);

        $this->sendDate($client, 'PATCH', $this->datePath($date), ['title' => 'Anniversary', 'month' => 6, 'day' => 16, 'year' => 2026]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testNonPositiveYearIsRejected(): void
    {
        $client = $this->createLoggedInClient();

        $this->sendDate($client, 'POST', '/api/me/dates', ['title' => 'Anniversary', 'month' => 9, 'day' => 13, 'year' => 0]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(
            '{"code":"validation_failed","violations":[{"field":"year","code":"invalid"}]}',
            $client->getResponse()->getContent(),
        );
    }

    private function createLoggedInClient(): KernelBrowser
    {
        $client = self::createClient();
        $this->owner = UserFactory::fromContainer(self::getContainer())->createUser();
        $client->loginUser($this->owner, 'api');

        return $client;
    }

    private function createForeignDate(): PersonalDate
    {
        $stranger = UserFactory::fromContainer(self::getContainer())->createUser('stranger');

        return $this->factory()->createPersonalDate($stranger);
    }

    private function factory(): PersonalDateFactory
    {
        return PersonalDateFactory::fromContainer(self::getContainer());
    }

    private function datePath(PersonalDate $date): string
    {
        return '/api/me/dates/'.$date->getUuid()->toRfc4122();
    }

    /**
     * @param array<string, string|int|bool|null> $payload
     */
    private function sendDate(KernelBrowser $client, string $method, string $path, array $payload): void
    {
        $client->jsonRequest($method, $path, $payload);
    }

    /**
     * @return list<string>
     */
    private function listedUuids(KernelBrowser $client): array
    {
        $dates = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($dates);

        return array_values(array_map(static fn (array $date): string => $date['uuid'], $dates));
    }

    private function findDate(Uuid $uuid): ?PersonalDate
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();
        $repository = self::getContainer()->get(PersonalDateRepository::class);
        self::assertInstanceOf(PersonalDateRepository::class, $repository);

        return $repository->findOneBy(['uuid' => $uuid]);
    }

    private function findOnlyDate(): PersonalDate
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();
        $repository = self::getContainer()->get(PersonalDateRepository::class);
        self::assertInstanceOf(PersonalDateRepository::class, $repository);
        $dates = $repository->findAll();
        self::assertCount(1, $dates);

        return $dates[0];
    }
}
