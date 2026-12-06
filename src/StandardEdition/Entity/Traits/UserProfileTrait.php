<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait UserProfileTrait
{
    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $firstName = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $lastName = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $salutation = 'du';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $pronouns = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $jobRole = null;

    /** @var array<string, string> */
    #[ORM\Column(type: 'json', options: ['default' => '[]'])]
    private array $contacts = [];

    #[ORM\Column(length: 10, options: ['default' => 'de'])]
    private string $preferredLocale = 'de';

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);
        return $this;
    }

    public function getDisplayName(): string
    {
        $fullName = trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? ''));
        return $fullName !== '' ? $fullName : $this->name;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName !== null ? trim($firstName) : null;
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName !== null ? trim($lastName) : null;
        return $this;
    }

    public function getSalutation(): ?string
    {
        return $this->salutation;
    }

    public function setSalutation(?string $salutation): static
    {
        $this->salutation = $salutation;
        return $this;
    }

    public function getPronouns(): ?string
    {
        return $this->pronouns;
    }

    public function setPronouns(?string $pronouns): static
    {
        $this->pronouns = $pronouns !== null ? trim($pronouns) : null;
        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title !== null ? trim($title) : null;
        return $this;
    }

    public function getJobRole(): ?string
    {
        return $this->jobRole;
    }

    public function setJobRole(?string $jobRole): static
    {
        $this->jobRole = $jobRole !== null ? trim($jobRole) : null;
        return $this;
    }

    /** @return array<string, string> */
    public function getContacts(): array
    {
        return $this->contacts;
    }

    /** @param array<string, string> $contacts */
    public function setContacts(array $contacts): static
    {
        $this->contacts = $contacts;
        return $this;
    }

    public function getPreferredLocale(): string
    {
        return $this->preferredLocale;
    }

    public function setPreferredLocale(string $preferredLocale): static
    {
        $this->preferredLocale = $preferredLocale ?: 'de';
        return $this;
    }
}
