<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PersonalDateRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: PersonalDateRepository::class)]
#[ORM\Table(name: 'personal_dates')]
final class PersonalDate implements Timestamped
{
    use RecordsTimestamps;

    // Assigned by the database on flush, so it cannot be readonly
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private readonly Uuid $uuid;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false)]
        private readonly User $user,
        #[ORM\Column(length: 255)]
        private string $title,
        #[ORM\Embedded(class: MonthDay::class, columnPrefix: false)]
        private MonthDay $monthDay,
        #[ORM\Column(type: Types::SMALLINT, nullable: true)]
        private ?int $year,
        #[ORM\Column(options: ['default' => false])]
        private bool $isPublic,
    ) {
        $this->uuid = Uuid::v7();
    }

    public function getUuid(): Uuid
    {
        return $this->uuid;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getMonthDay(): MonthDay
    {
        return $this->monthDay;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function getDeletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function editDetails(string $title, MonthDay $monthDay, ?int $year, bool $isPublic): void
    {
        $this->title = $title;

        if (!$this->monthDay->equals($monthDay)) {
            $this->monthDay = $monthDay;
        }

        $this->year = $year;
        $this->isPublic = $isPublic;
    }

    public function delete(DateTimeImmutable $now): void
    {
        $this->deletedAt = $now;
    }
}
