<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Syntaxys\Dyddit\StandardEdition\Entity\Traits\UserAuthenticationTrait;
use Syntaxys\Dyddit\StandardEdition\Entity\Traits\UserEmailTrait;
use Syntaxys\Dyddit\StandardEdition\Entity\Traits\UserProfileTrait;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'dyddit_user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    use UserProfileTrait;
    use UserEmailTrait;
    use UserAuthenticationTrait;

    public const ROLE_ID_SUPER_ADMIN = 0;
    public const ROLE_ID_ADMIN = 1;
    public const ROLE_ID_MEMBER = 2;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 36, unique: true)]
    private string $uuid;

    #[ORM\Column(type: 'smallint', options: ['default' => self::ROLE_ID_MEMBER])]
    private int $roleId = self::ROLE_ID_MEMBER;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $isActive = true;

    public function __construct(?string $uuid = null)
    {
        $this->uuid = $uuid ?? Uuid::v4()->toRfc4122();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function setUuid(string $uuid): static
    {
        $this->uuid = $uuid;
        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoleId(): int
    {
        return $this->roleId;
    }

    public function setRoleId(int $roleId): static
    {
        if (!in_array($roleId, [self::ROLE_ID_SUPER_ADMIN, self::ROLE_ID_ADMIN, self::ROLE_ID_MEMBER], true)) {
            throw new \InvalidArgumentException(sprintf('Invalid role ID "%d".', $roleId));
        }

        $this->roleId = $roleId;
        $this->roles = match ($roleId) {
            self::ROLE_ID_SUPER_ADMIN => ['ROLE_SUPER_ADMIN'],
            self::ROLE_ID_ADMIN => ['ROLE_ADMIN'],
            default => [],
        };

        return $this;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        $roles = match ($this->roleId) {
            self::ROLE_ID_SUPER_ADMIN => ['ROLE_SUPER_ADMIN', 'ROLE_USER'],
            self::ROLE_ID_ADMIN => ['ROLE_ADMIN', 'ROLE_USER'],
            default => ['ROLE_USER'],
        };

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        if (in_array('ROLE_SUPER_ADMIN', $roles, true)) {
            $this->roleId = self::ROLE_ID_SUPER_ADMIN;
        } elseif (in_array('ROLE_ADMIN', $roles, true)) {
            $this->roleId = self::ROLE_ID_ADMIN;
        } else {
            $this->roleId = self::ROLE_ID_MEMBER;
        }

        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return $this->roleId === self::ROLE_ID_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->roleId === self::ROLE_ID_ADMIN;
    }

    public function isMember(): bool
    {
        return $this->roleId === self::ROLE_ID_MEMBER;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // Plain-text credentials are never stored on the entity
    }
}