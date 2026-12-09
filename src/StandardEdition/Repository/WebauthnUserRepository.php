<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;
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
        private readonly RequestStack $requestStack,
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

        if (!$user instanceof User) {
            return null;
        }

        $request = $this->requestStack->getCurrentRequest();
        if ($request && $request->getPathInfo() === '/webauthn/register/options') {
            $currentUser = $this->security->getUser();
            $isOwnLoggedInAccount = $currentUser instanceof User && $currentUser->getId() === $user->getId();
            $isInvitedOrInactive = $user->getInvitationToken() !== null || !$user->isActive();
            $isRecovery = $this->userRepository->findActiveRecoveryUser()?->getId() === $user->getId();
            $isInviteSession = $this->userRepository->findActiveInvitedUser()?->getId() === $user->getId();

            if ($isOwnLoggedInAccount || $isInvitedOrInactive || $isRecovery || $isInviteSession) {
                return null;
            }
        }

        return $this->toPublicKeyCredentialUserEntity($user);
    }

    public function generateUserEntity(?string $username, ?string $displayName): PublicKeyCredentialUserEntity
    {
        $normalizedEmail = mb_strtolower(trim((string) $username));
        $baseName = trim((string) $displayName) !== '' ? trim((string) $displayName) : $normalizedEmail;
        $labelWithTimestamp = sprintf('%s (%s)', $baseName, (new \DateTimeImmutable())->format('d.m.Y H:i'));

        $currentUser = $this->security->getUser();
        if ($currentUser instanceof User && $currentUser->getEmail() === $normalizedEmail) {
            return new PublicKeyCredentialUserEntity(
                name: $normalizedEmail,
                id: $currentUser->getUuid(),
                displayName: $labelWithTimestamp,
            );
        }

        $existingUser = $this->userRepository->findOneBy(['email' => $normalizedEmail]);
        if ($existingUser instanceof User) {
            return new PublicKeyCredentialUserEntity(
                name: $normalizedEmail,
                id: $existingUser->getUuid(),
                displayName: $labelWithTimestamp,
            );
        }

        return new PublicKeyCredentialUserEntity(
            name: $normalizedEmail,
            id: Uuid::v4()->toRfc4122(),
            displayName: $labelWithTimestamp,
        );
    }

    public function saveUserEntity(PublicKeyCredentialUserEntity $userEntity): void
    {
        $user = $this->userRepository->findOneBy(['uuid' => $userEntity->id]);

        if ($user instanceof User) {
            if ($user->getInvitationToken() !== null || !$user->isActive()) {
                $user->setInvitationToken(null);
                $user->setInvitationExpiresAt(null);
                $user->setEmailVerifiedAt(new \DateTimeImmutable());
                $user->setIsActive(true);
            }
            $user->setRecoveryToken(null);
            $user->setRecoveryExpiresAt(null);
            $this->userRepository->save($user);

            return;
        }

        $newUser = new User($userEntity->id);
        $newUser->setEmail($userEntity->name);
        $newUser->setName(preg_replace('/\s*\(\d{2}\.\d{2}\.\d{4}\s+\d{2}:\d{2}\)$/', '', $userEntity->displayName) ?: $userEntity->displayName);

        if (!$this->userRepository->hasAnyUser()) {
            $newUser->setRoleId(User::ROLE_ID_SUPER_ADMIN);
        }

        $this->userRepository->save($newUser);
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

