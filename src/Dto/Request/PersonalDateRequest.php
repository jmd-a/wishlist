<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Validator\ValidPersonalDate;
use Symfony\Component\Validator\Constraints as Assert;

// Used for both creation and update: a PATCH carries the whole date
#[ValidPersonalDate]
final readonly class PersonalDateRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public ?string $title = null,
        #[Assert\NotBlank]
        #[Assert\Range(min: 1, max: 12)]
        public ?int $month = null,
        #[Assert\NotBlank]
        #[Assert\Range(min: 1, max: 31)]
        public ?int $day = null,
        #[Assert\Positive]
        public ?int $year = null,
        public bool $isPublic = false,
    ) {
    }
}
