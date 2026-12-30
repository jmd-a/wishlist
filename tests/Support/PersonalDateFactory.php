<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\MonthDay;
use App\Entity\PersonalDate;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;

final readonly class PersonalDateFactory
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public static function fromContainer(ContainerInterface $container): self
    {
        $entityManager = $container->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return new self($entityManager);
    }

    public function createPersonalDate(
        User $user,
        string $title = 'Anniversary',
        MonthDay $monthDay = new MonthDay(9, 13),
        ?int $year = 2015,
        bool $isPublic = false,
        bool $isDeleted = false,
    ): PersonalDate {
        $personalDate = new PersonalDate($user, $title, $monthDay, $year, $isPublic);

        if ($isDeleted) {
            $personalDate->delete(new DateTimeImmutable('2026-01-01 00:00:00'));
        }

        $this->entityManager->persist($personalDate);
        $this->entityManager->flush();

        return $personalDate;
    }
}
