<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Enum\Currency;
use App\Enum\Locale;
use App\Enum\OwnOccasionsPreference;
use App\Enum\Theme;
use App\Validator\NotInFuture;
use App\Validator\UniqueUsername;
use App\Validator\ValidUsername;
use DateTimeImmutable;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

// A null field means "not provided": only provided fields are changed
final readonly class UpdateProfileRequest
{
    #[Assert\NotBlank(allowNull: true)]
    #[ValidUsername]
    #[UniqueUsername]
    public ?string $username;

    #[Assert\NotBlank(allowNull: true)]
    #[Assert\Length(max: 255)]
    public ?string $firstName;

    // An empty string clears the last name
    #[Assert\Length(max: 255)]
    public ?string $lastName;

    // The leading "!" resets the time part, so the date compares cleanly with "today"
    #[Context([DateTimeNormalizer::FORMAT_KEY => '!Y-m-d'])]
    #[NotInFuture]
    public ?DateTimeImmutable $birthDate;

    public ?bool $isBirthdayPublic;

    public ?Currency $displayCurrency;

    public ?Locale $locale;

    public ?Theme $theme;

    public ?OwnOccasionsPreference $ownOccasionsPreference;

    public function __construct(
        ?string $username = null,
        ?string $firstName = null,
        ?string $lastName = null,
        ?DateTimeImmutable $birthDate = null,
        ?bool $isBirthdayPublic = null,
        ?Currency $displayCurrency = null,
        ?Locale $locale = null,
        ?Theme $theme = null,
        ?OwnOccasionsPreference $ownOccasionsPreference = null,
    ) {
        $this->username = null === $username ? null : mb_strtolower($username);
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->birthDate = $birthDate;
        $this->isBirthdayPublic = $isBirthdayPublic;
        $this->displayCurrency = $displayCurrency;
        $this->locale = $locale;
        $this->theme = $theme;
        $this->ownOccasionsPreference = $ownOccasionsPreference;
    }
}
