<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Bundle\SecurityBundle\Security;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Entity\WebauthnCredential;
use Webauthn\Bundle\Repository\CanGenerateUserEntity;
use Webauthn\Bundle\Repository\CanRegisterUserEntity;
use Webauthn\Bundle\Repository\PublicKeyCredentialUserEntityRepositoryInterface;
use Webauthn\PublicKeyCredentialUserEntity;

class WebauthnUserRepository implements PublicKeyCredentialUserEntityRepositoryInterface, CanGenerateUserEntity, CanRegisterUserEntity
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    public function findOneByUsername(string $username): ?PublicKeyCredentialUserEntity
    {
        $normalizedEmail = mb_strtolower(trim($username));

        $currentUser = $this->security->getUser();
        if ($currentUser instanceof User && $currentUser->getEmail() === $normalizedEmail) {
            return null;
        }
        if ($this->userRepository->findActiveRecoveryUser() instanceof User) {
            return null;
        }
        if ($this->userRepository->findActiveInvitedUser() instanceof User) {
            return null;
        }

        $user = $this->userRepository->findOneBy(['email' => $normalizedEmail]);

        if ($user instanceof User) {
            // Einladung, unvollständige Registrierung oder noch kein Passkey vorhanden -> erlauben
            $hasPasskey = $this->entityManager
                ->getRepository(WebauthnCredential::class)
                ->count(['userHandle' => $user->getUuid()]) > 0;

            if (!$hasPasskey || $user->getInvitationToken() !== null || !$user->isActive()) {
                return null;
            }
        }

        return $user ? $this->toPublicKeyCredentialUserEntity($user) : null;
    }

    public function findOneByUserHandle(string $userHandle): ?PublicKeyCredentialUserEntity
    {
        $user = $this->userRepository->findOneBy(['uuid' => $userHandle]);

        return $user ? $this->toPublicKeyCredentialUserEntity($user) : null;
    }

	public function generateUserEntity(?string $username, ?string $displayName): PublicKeyCredentialUserEntity
	{
		return new PublicKeyCredentialUserEntity(
			name: mb_strtolower(trim((string) $username)),
			id: Uuid::v4()->toRfc4122(),
			displayName: trim((string) $displayName),
		);
	}

    public function saveUserEntity(PublicKeyCredentialUserEntity $userEntity): void
    {
        $user = $this->userRepository->findOneBy(['uuid' => $userEntity->id]);

        if (!$user) {
			 $currentUser = $this->security->getUser();
			 if ($currentUser instanceof User) {
				 return;
			 }
            // Check if this registration completes an active CLI admin recovery
            $recoveryUser = $this->userRepository->findActiveRecoveryUser();
            if ($recoveryUser instanceof User) {
                $oldUuid = $recoveryUser->getUuid();
                $recoveryUser->setUuid($userEntity->id);
                if ($userEntity->name !== '' && filter_var($userEntity->name, FILTER_VALIDATE_EMAIL)) {
                    $recoveryUser->setEmail($userEntity->name);
                }
                $recoveryUser->setRecoveryToken(null);
                $recoveryUser->setRecoveryExpiresAt(null);
                $this->userRepository->save($recoveryUser);

                // Re-link any existing passkeys of this user to the updated user handle
                $existingCreds = $this->entityManager->getRepository(WebauthnCredential::class)->findBy(['userHandle' => $oldUuid]);
                foreach ($existingCreds as $cred) {
                    $cred->setUserHandle($userEntity->id);
                }
                $this->entityManager->flush();

                return;
            }

            // Check if this registration completes an invited user onboarding
            $invitedUser = $this->userRepository->findActiveInvitedUser();
            if (!$invitedUser instanceof User) {
                $candidate = $this->userRepository->findOneBy(['email' => mb_strtolower(trim($userEntity->name))]);
                if ($candidate instanceof User && ($candidate->getInvitationToken() !== null || !$candidate->isActive())) {
                    $invitedUser = $candidate;
                }
            }

            if ($invitedUser instanceof User && $invitedUser->getEmail() === mb_strtolower(trim($userEntity->name))) {
                $invitedUser->setUuid($userEntity->id);
                if ($userEntity->displayName !== '') {
                    $invitedUser->setName($userEntity->displayName);
                }
                $invitedUser->setInvitationToken(null);
                $invitedUser->setInvitationExpiresAt(null);
                $invitedUser->setEmailVerifiedAt(new \DateTimeImmutable());
                $invitedUser->setIsActive(true);
                $this->userRepository->save($invitedUser);

                return;
            }

            $user = new User($userEntity->id);
            $user->setEmail($userEntity->name);
            $user->setName($userEntity->displayName);

            if (!$this->userRepository->hasAnyUser()) {
                $user->setRoleId(User::ROLE_ID_SUPER_ADMIN);
            }
        }

        $user->setRecoveryToken(null);
        $user->setRecoveryExpiresAt(null);

        $this->userRepository->save($user);

    }

    private function toPublicKeyCredentialUserEntity(User $user): PublicKeyCredentialUserEntity
    {
        return new PublicKeyCredentialUserEntity(
            name: $user->getEmail(),
            id: $user->getUuid(),
            displayName: $user->getName(),
        );
    }
}
