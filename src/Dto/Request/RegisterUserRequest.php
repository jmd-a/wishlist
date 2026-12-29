<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Enum\Currency;
use App\Validator\NotInFuture;
use App\Validator\UniqueUsername;
use DateTimeImmutable;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class RegisterUserRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 255)]
    #[Assert\Regex(pattern: '/^[a-z0-9_.\-]+$/D')]
    #[UniqueUsername]
    public ?string $username;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 4096)]
    public ?string $password;

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $firstName;

    #[Assert\Length(min: 1, max: 255)]
    public ?string $lastName;

    // The leading "!" resets the time part, so the date compares cleanly with "today"
    #[Context([DateTimeNormalizer::FORMAT_KEY => '!Y-m-d'])]
    #[Assert\NotBlank]
    #[NotInFuture]
    public ?DateTimeImmutable $birthDate;

    #[Assert\NotBlank]
    public ?Currency $displayCurrency;

    public function __construct(
        ?string $username = null,
        ?string $password = null,
        ?string $firstName = null,
        ?string $lastName = null,
        ?DateTimeImmutable $birthDate = null,
        ?Currency $displayCurrency = null,
    ) {
        $this->username = null === $username ? null : mb_strtolower($username);
        $this->password = $password;
        $this->firstName = $firstName;
        $this->lastName = '' === $lastName ? null : $lastName;
        $this->birthDate = $birthDate;
        $this->displayCurrency = $displayCurrency;
    }
}
