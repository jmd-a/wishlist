<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Currency;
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
final class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    // Assigned by the database on flush, so it cannot be readonly
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isAdmin = false;

    public function __construct(
        #[ORM\Column(length: 255)]
        private readonly string $username,
        #[ORM\Column(length: 255)]
        private readonly string $passwordHash,
        #[ORM\Column(length: 255)]
        private readonly string $firstName,
        #[ORM\Column(length: 255, nullable: true)]
        private readonly ?string $lastName,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private readonly DateTimeImmutable $birthDate,
        #[ORM\Column(length: 3, enumType: Currency::class)]
        private readonly Currency $displayCurrency,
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
