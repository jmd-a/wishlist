<?php

declare(strict_types=1);

namespace App\Dto\Response;

use App\Entity\User;
use App\Enum\Currency;

final readonly class CurrentUserResponse
{
    public function __construct(
        public string $username,
        public string $firstName,
        public ?string $lastName,
        public string $birthDate,
        public Currency $displayCurrency,
    ) {
    }

    public static function fromUser(User $user): self
    {
        return new self(
            $user->getUsername(),
            $user->getFirstName(),
            $user->getLastName(),
            $user->getBirthDate()->format('Y-m-d'),
            $user->getDisplayCurrency(),
        );
    }
}
