<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\PersonalDate;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<PersonalDate>
 */
final class PersonalDateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PersonalDate::class);
    }

    /**
     * @return list<PersonalDate>
     */
    public function findActiveByUser(User $user): array
    {
        // The id keeps the order of equal dates stable
        return $this->createQueryBuilder('personalDate')
            ->andWhere('personalDate.user = :user')
            ->andWhere('personalDate.deletedAt IS NULL')
            ->setParameter('user', $user)
            ->orderBy('personalDate.monthDay.month')
            ->addOrderBy('personalDate.monthDay.day')
            ->addOrderBy('personalDate.id')
            ->getQuery()
            ->getResult();
    }

    public function findActiveOwnedBy(User $user, Uuid $uuid): ?PersonalDate
    {
        return $this->createQueryBuilder('personalDate')
            ->andWhere('personalDate.user = :user')
            ->andWhere('personalDate.uuid = :uuid')
            ->andWhere('personalDate.deletedAt IS NULL')
            ->setParameter('user', $user)
            ->setParameter('uuid', $uuid, 'uuid')
            ->getQuery()
            ->getOneOrNullResult();
    }
}
