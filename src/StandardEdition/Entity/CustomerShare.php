<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'dyddit_customer_share')]
#[ORM\UniqueConstraint(name: 'uniq_customer_shared_user', columns: ['customer_id', 'shared_with_id'])]
class CustomerShare
{
    public const PERMISSION_READ = 'read';
    public const PERMISSION_WRITE = 'write';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Customer::class, inversedBy: 'shares')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Customer $customer;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $sharedWith;

    #[ORM\Column(length: 10)]
    private string $permission = self::PERMISSION_READ;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(Customer $customer, User $sharedWith, string $permission = self::PERMISSION_READ)
    {
        $this->customer = $customer;
        $this->sharedWith = $sharedWith;
        $this->setPermission($permission);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomer(): Customer
    {
        return $this->customer;
    }

    public function getSharedWith(): User
    {
        return $this->sharedWith;
    }

    public function getPermission(): string
    {
        return $this->permission;
    }

    public function setPermission(string $permission): static
    {
        if (!in_array($permission, [self::PERMISSION_READ, self::PERMISSION_WRITE], true)) {
            throw new \InvalidArgumentException(sprintf('Invalid share permission "%s".', $permission));
        }

        $this->permission = $permission;
        return $this;
    }

    public function isWritable(): bool
    {
        return $this->permission === self::PERMISSION_WRITE;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
