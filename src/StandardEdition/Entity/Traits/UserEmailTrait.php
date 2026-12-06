<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait UserEmailTrait
{
    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $emailVerifiedAt = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $backupEmail = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $backupEmailVerifiedAt = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $pendingEmail = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $pendingBackupEmail = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $emailVerificationToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $emailVerificationExpiresAt = null;

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));
        return $this;
    }

    public function getEmailVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function setEmailVerifiedAt(?\DateTimeImmutable $emailVerifiedAt): static
    {
        $this->emailVerifiedAt = $emailVerifiedAt;
        return $this;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function getBackupEmail(): ?string
    {
        return $this->backupEmail;
    }

    public function setBackupEmail(?string $backupEmail): static
    {
        $normalized = $backupEmail !== null ? mb_strtolower(trim($backupEmail)) : null;
        $this->backupEmail = $normalized !== '' ? $normalized : null;
        return $this;
    }

    public function getBackupEmailVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->backupEmailVerifiedAt;
    }

    public function setBackupEmailVerifiedAt(?\DateTimeImmutable $backupEmailVerifiedAt): static
    {
        $this->backupEmailVerifiedAt = $backupEmailVerifiedAt;
        return $this;
    }

    public function isBackupEmailVerified(): bool
    {
        return $this->backupEmail !== null && $this->backupEmailVerifiedAt !== null;
    }

    public function getPendingEmail(): ?string
    {
        return $this->pendingEmail;
    }

    public function setPendingEmail(?string $pendingEmail): static
    {
        $normalized = $pendingEmail !== null ? mb_strtolower(trim($pendingEmail)) : null;
        $this->pendingEmail = $normalized !== '' ? $normalized : null;
        return $this;
    }

    public function getPendingBackupEmail(): ?string
    {
        return $this->pendingBackupEmail;
    }

    public function setPendingBackupEmail(?string $pendingBackupEmail): static
    {
        $normalized = $pendingBackupEmail !== null ? mb_strtolower(trim($pendingBackupEmail)) : null;
        $this->pendingBackupEmail = $normalized !== '' ? $normalized : null;
        return $this;
    }

    public function getEmailVerificationToken(): ?string
    {
        return $this->emailVerificationToken;
    }

    public function setEmailVerificationToken(?string $emailVerificationToken): static
    {
        $this->emailVerificationToken = $emailVerificationToken;
        return $this;
    }

    public function getEmailVerificationExpiresAt(): ?\DateTimeImmutable
    {
        return $this->emailVerificationExpiresAt;
    }

    public function setEmailVerificationExpiresAt(?\DateTimeImmutable $emailVerificationExpiresAt): static
    {
        $this->emailVerificationExpiresAt = $emailVerificationExpiresAt;
        return $this;
    }

    public function isEmailVerificationTokenValid(): bool
    {
        return $this->emailVerificationToken !== null
            && $this->emailVerificationExpiresAt !== null
            && $this->emailVerificationExpiresAt > new \DateTimeImmutable();
    }
}
