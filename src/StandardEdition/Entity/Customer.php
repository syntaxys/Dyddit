<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;

#[ORM\Entity(repositoryClass: CustomerRepository::class)]
#[ORM\Table(name: 'dyddit_customer')]
class Customer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $owner;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $customerNumber = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $hourlyRate = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $currency = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isArchived = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, CustomerShare> */
    #[ORM\OneToMany(mappedBy: 'customer', targetEntity: CustomerShare::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $shares;

    public function __construct(User $owner)
    {
        $this->owner = $owner;
        $this->createdAt = new \DateTimeImmutable();
        $this->shares = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function setOwner(User $owner): static
    {
        $this->owner = $owner;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);
        return $this;
    }

    public function getCustomerNumber(): ?string
    {
        return $this->customerNumber;
    }

    public function setCustomerNumber(?string $customerNumber): static
    {
        $trimmed = $customerNumber !== null ? trim($customerNumber) : null;
        $this->customerNumber = ($trimmed !== '') ? $trimmed : null;
        return $this;
    }

    public function getHourlyRate(): ?float
    {
        return $this->hourlyRate !== null ? (float) $this->hourlyRate : null;
    }

    public function getHourlyRateRaw(): string
    {
        return $this->hourlyRate !== null ? number_format((float) $this->hourlyRate, 2, '.', '') : '';
    }

    public function setHourlyRate(?float $hourlyRate): static
    {
        $this->hourlyRate = $hourlyRate !== null ? number_format(round($hourlyRate, 2), 2, '.', '') : null;
        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): static
    {
        $cleaned = $currency !== null ? strtoupper(mb_substr(preg_replace('/[^A-Za-z]/', '', $currency) ?: '', 0, 5)) : null;
        $this->currency = ($cleaned !== '') ? $cleaned : null;
        return $this;
    }

    public function isArchived(): bool
    {
        return $this->isArchived;
    }

    public function setIsArchived(bool $isArchived): static
    {
        $this->isArchived = $isArchived;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /** @return Collection<int, CustomerShare> */
    public function getShares(): Collection
    {
        return $this->shares;
    }
}
