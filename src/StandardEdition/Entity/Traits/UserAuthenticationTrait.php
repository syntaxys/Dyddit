<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait UserAuthenticationTrait
{
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $passwordResetToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $passwordResetExpiresAt = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $recoveryToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $recoveryExpiresAt = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $invitationToken = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $invitationExpiresAt = null;

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;
        return $this;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    public function getPasswordResetToken(): ?string
    {
        return $this->passwordResetToken;
    }

    public function setPasswordResetToken(?string $passwordResetToken): static
    {
        $this->passwordResetToken = $passwordResetToken;
        return $this;
    }

    public function getPasswordResetExpiresAt(): ?\DateTimeImmutable
    {
        return $this->passwordResetExpiresAt;
    }

    public function setPasswordResetExpiresAt(?\DateTimeImmutable $passwordResetExpiresAt): static
    {
        $this->passwordResetExpiresAt = $passwordResetExpiresAt;
        return $this;
    }

    public function isPasswordResetTokenValid(): bool
    {
        return $this->passwordResetToken !== null
            && $this->passwordResetExpiresAt !== null
            && $this->passwordResetExpiresAt > new \DateTimeImmutable();
    }

    public function getRecoveryToken(): ?string
    {
        return $this->recoveryToken;
    }

    public function setRecoveryToken(?string $recoveryToken): static
    {
        $this->recoveryToken = $recoveryToken;
		return $this;
	}

	public function getRecoveryExpiresAt(): ?\DateTimeImmutable
	{
		return $this->recoveryExpiresAt;
	}

	public function setRecoveryExpiresAt(?\DateTimeImmutable $recoveryExpiresAt): static
	{
		$this->recoveryExpiresAt = $recoveryExpiresAt;
		return $this;
	}

	public function isRecoveryTokenValid(): bool
	{
		return $this->recoveryToken !== null
		&& $this->recoveryExpiresAt !== null
		&& $this->recoveryExpiresAt > new \DateTimeImmutable();
	}
    public function getInvitationToken(): ?string
    {
        return $this->invitationToken;
    }

    public function setInvitationToken(?string $invitationToken): static
    {
        $this->invitationToken = $invitationToken;
        return $this;
    }

    public function getInvitationExpiresAt(): ?\DateTimeImmutable
    {
        return $this->invitationExpiresAt;
    }

    public function setInvitationExpiresAt(?\DateTimeImmutable $invitationExpiresAt): static
    {
        $this->invitationExpiresAt = $invitationExpiresAt;
        return $this;
    }

    public function isInvitationTokenValid(): bool
    {
        return $this->invitationToken !== null
            && $this->invitationExpiresAt !== null
            && $this->invitationExpiresAt > new \DateTimeImmutable();
    }

    public function isInvitationPending(): bool
    {
        return $this->invitationToken !== null;
    }
}