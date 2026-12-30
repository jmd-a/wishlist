<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\PersonalDate;

final readonly class PersonalDateResponse
{
    public function __construct(
        public string $uuid,
        public string $title,
        public int $month,
        public int $day,
        public ?int $year,
        public bool $isPublic,
    ) {
    }

    public static function fromPersonalDate(PersonalDate $personalDate): self
    {
        return new self(
            $personalDate->getUuid()->toRfc4122(),
            $personalDate->getTitle(),
            $personalDate->getMonthDay()->getMonth(),
            $personalDate->getMonthDay()->getDay(),
            $personalDate->getYear(),
            $personalDate->isPublic(),
        );
    }
}
