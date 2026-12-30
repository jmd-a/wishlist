<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Currency;
use App\Enum\Locale;
use App\Enum\OwnOccasionsPreference;
use App\Enum\Theme;
use App\Repository\UserRepository;
use DateTimeImmutable;
use Deprecated;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use LogicException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'users_username_unique', columns: ['username'])]
final class User implements UserInterface, PasswordAuthenticatedUserInterface, Timestamped
{
    use RecordsTimestamps;

    // Assigned by the database on flush, so it cannot be readonly
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isAdmin = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $isBirthdayPublic = false;

    #[ORM\Column(length: 20, enumType: OwnOccasionsPreference::class, options: ['default' => 'all'])]
    private OwnOccasionsPreference $ownOccasionsPreference = OwnOccasionsPreference::All;

    #[ORM\Column(length: 2, nullable: true, enumType: Locale::class)]
    private ?Locale $locale = null;

    #[ORM\Column(length: 10, enumType: Theme::class, options: ['default' => 'system'])]
    private Theme $theme = Theme::System;

    // No deletion behaviour yet: it comes with the admin task
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $deletedAt = null;

    public function __construct(
        #[ORM\Column(length: 255)]
        private string $username,
        #[ORM\Column(length: 255)]
        private string $passwordHash,
        #[ORM\Column(length: 255)]
        private string $firstName,
        #[ORM\Column(length: 255, nullable: true)]
        private ?string $lastName,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private DateTimeImmutable $birthDate,
        #[ORM\Column(length: 3, enumType: Currency::class)]
        private Currency $displayCurrency,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function getBirthDate(): DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function getDisplayCurrency(): Currency
    {
        return $this->displayCurrency;
    }

    public function isBirthdayPublic(): bool
    {
        return $this->isBirthdayPublic;
    }

    public function getOwnOccasionsPreference(): OwnOccasionsPreference
    {
        return $this->ownOccasionsPreference;
    }

    public function getLocale(): ?Locale
    {
        return $this->locale;
    }

    public function getTheme(): Theme
    {
        return $this->theme;
    }

    public function changeUsername(string $username): void
    {
        $this->username = $username;
    }

    public function changePassword(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function editProfile(
        string $firstName,
        ?string $lastName,
        DateTimeImmutable $birthDate,
        bool $isBirthdayPublic,
    ): void {
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        if ($this->birthDate->format('Y-m-d') !== $birthDate->format('Y-m-d')) {
            $this->birthDate = $birthDate;
        }

        $this->isBirthdayPublic = $isBirthdayPublic;
    }

    public function changePreferences(
        Currency $displayCurrency,
        ?Locale $locale,
        Theme $theme,
        OwnOccasionsPreference $ownOccasionsPreference,
    ): void {
        $this->displayCurrency = $displayCurrency;
        $this->locale = $locale;
        $this->theme = $theme;
        $this->ownOccasionsPreference = $ownOccasionsPreference;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

    public function grantAdmin(): void
    {
        $this->isAdmin = true;
    }

    /**
     * @return non-empty-string
     */
    public function getUserIdentifier(): string
    {
        if ('' === $this->username) {
            throw new LogicException('User must have a username.');
        }

        return $this->username;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    #[Deprecated]
    public function eraseCredentials(): void
    {
    }
}
