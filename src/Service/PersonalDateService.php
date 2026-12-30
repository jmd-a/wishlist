<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Request\PersonalDateRequest;
use App\Entity\MonthDay;
use App\Entity\PersonalDate;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;

final readonly class PersonalDateService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {
    }

    public function create(User $user, PersonalDateRequest $request): PersonalDate
    {
        \assert(null !== $request->title);

        $personalDate = new PersonalDate($user, $request->title, $this->resolveMonthDay($request), $request->year, $request->isPublic);
        $this->entityManager->persist($personalDate);
        $this->entityManager->flush();

        return $personalDate;
    }

    public function edit(PersonalDate $personalDate, PersonalDateRequest $request): void
    {
        \assert(null !== $request->title);

        $personalDate->editDetails($request->title, $this->resolveMonthDay($request), $request->year, $request->isPublic);
        $this->entityManager->flush();
    }

    public function delete(PersonalDate $personalDate): void
    {
        $personalDate->delete($this->clock->now());
        $this->entityManager->flush();
    }

    private function resolveMonthDay(PersonalDateRequest $request): MonthDay
    {
        \assert(null !== $request->month && null !== $request->day);

        return new MonthDay($request->month, $request->day);
    }
}
