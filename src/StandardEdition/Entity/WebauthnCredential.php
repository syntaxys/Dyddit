<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Syntaxys\Dyddit\StandardEdition\Repository\WebauthnCredentialRepository;
use Webauthn\CredentialRecord;
use Webauthn\TrustPath\EmptyTrustPath;
use Webauthn\TrustPath\TrustPath;

#[ORM\Entity(repositoryClass: WebauthnCredentialRepository::class)]
#[ORM\Table(name: 'dyddit_webauthn_credential')]
class WebauthnCredential
{
    #[ORM\Id]
    #[ORM\Column(length: 36, unique: true)]
    private string $id;

    #[ORM\Column(type: 'text')]
    private string $publicKeyCredentialId;

    #[ORM\Column(length: 50)]
    private string $type;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $transports = [];

    #[ORM\Column(length: 50)]
    private string $attestationType;

    #[ORM\Column(type: 'text')]
    private string $trustPath;

    #[ORM\Column(length: 36)]
    private string $aaguid;

    #[ORM\Column(type: 'text')]
    private string $credentialPublicKey;

    #[ORM\Column(length: 100)]
    private string $userHandle;

    #[ORM\Column(type: 'integer')]
    private int $counter;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $otherUI = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $backupEligible = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $backupStatus = null;

    #[ORM\Column(type: 'boolean', nullable: true)]
    private ?bool $uvInitialized = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $label = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

	#[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    public static function fromCredentialRecord(CredentialRecord $record): self
    {
        $entity = new self();
        $entity->id = Uuid::v4()->toRfc4122();
        $entity->createdAt = new \DateTimeImmutable();
        $entity->updateFromCredentialRecord($record);

        return $entity;
    }

    public function updateFromCredentialRecord(CredentialRecord $record): void
    {
        // Store binary and serialized values safely as base64 in SQLite
        $this->publicKeyCredentialId = base64_encode($record->publicKeyCredentialId);
        $this->type = $record->type;
        $this->transports = $record->transports;
        $this->attestationType = $record->attestationType;
        $this->trustPath = base64_encode(serialize($record->trustPath));
        $this->aaguid = (string) $record->aaguid;
        $this->credentialPublicKey = base64_encode($record->credentialPublicKey);
        $this->userHandle = $record->userHandle;
        $this->counter = $record->counter;
        $this->otherUI = $record->otherUI;
        $this->backupEligible = $record->backupEligible;
        $this->backupStatus = $record->backupStatus;
        $this->uvInitialized = $record->uvInitialized;
    }

    public function toCredentialRecord(): CredentialRecord
    {
        $trustPath = unserialize(base64_decode($this->trustPath, true) ?: '');
        if (!$trustPath instanceof TrustPath) {
            $trustPath = new EmptyTrustPath();
        }

        return new CredentialRecord(
            publicKeyCredentialId: base64_decode($this->publicKeyCredentialId, true) ?: '',
            type: $this->type,
            transports: $this->transports,
            attestationType: $this->attestationType,
            trustPath: $trustPath,
            aaguid: Uuid::fromString($this->aaguid),
            credentialPublicKey: base64_decode($this->credentialPublicKey, true) ?: '',
            userHandle: $this->userHandle,
            counter: $this->counter,
            otherUI: $this->otherUI,
            backupEligible: $this->backupEligible,
            backupStatus: $this->backupStatus,
            uvInitialized: $this->uvInitialized,
        );
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUserHandle(): string
    {
        return $this->userHandle;
    }

    public function setUserHandle(string $userHandle): static
    {
        $this->userHandle = $userHandle;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $trimmed = $label !== null ? trim($label) : null;
        $this->label = ($trimmed !== '') ? $trimmed : null;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getTransports(): array
    {
        return $this->transports;
    }

    public function isBackupStatus(): ?bool
    {
        return $this->backupStatus;
    }

    public function getAaguid(): string
    {
        return $this->aaguid;
    }

    public function getLastUsedAt(): ?\DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function setLastUsedAt(?\DateTimeImmutable $lastUsedAt): static
    {
        $this->lastUsedAt = $lastUsedAt;

        return $this;
    }
}
