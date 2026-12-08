<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements UserLoaderInterface
{
    private bool $bypassedRegistrationCheck = false;

    public function __construct(
        ManagerRegistry $registry,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
    ) {
        parent::__construct($registry, User::class);
    }

    public function loadUserByIdentifier(string $identifier): User
    {
        $normalizedEmail = mb_strtolower(trim($identifier));
        $user = $this->findOneBy(['email' => $normalizedEmail]);

        if (!$user instanceof User) {
            throw new UserNotFoundException(sprintf('User "%s" not found.', $identifier));
        }

        $request = $this->requestStack->getCurrentRequest();
        if (
            !$this->bypassedRegistrationCheck &&
            $request &&
            $request->getPathInfo() === '/webauthn/register'
        ) {
            $currentUser = $this->security->getUser();
            $isOwnLoggedInAccount = $currentUser instanceof User && $currentUser->getId() === $user->getId();
            $isInvitedOrInactive = $user->getInvitationToken() !== null || !$user->isActive();
            $isRecovery = $this->findActiveRecoveryUser()?->getId() === $user->getId();
            $isInviteSession = $this->findActiveInvitedUser()?->getId() === $user->getId();

            if ($isOwnLoggedInAccount || $isInvitedOrInactive || $isRecovery || $isInviteSession) {
                $this->bypassedRegistrationCheck = true;
                throw new UserNotFoundException('Allowing passkey registration for onboarding, recovery, or current user.');
            }
        }

        return $user;
    }

    public function hasAnyUser(): bool
    {
        return $this->count([]) > 0;
    }

    public function save(User $user, bool $flush = true): void
    {
        $this->getEntityManager()->persist($user);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findActiveRecoveryUser(): ?User
    {
        $qb = $this->createQueryBuilder('u')
            ->where('u.recoveryToken IS NOT NULL')
            ->andWhere('u.recoveryExpiresAt IS NOT NULL')
            ->andWhere('u.recoveryExpiresAt > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1);

        return $qb->getQuery()->getOneOrNullResult();
    }

    public function findActiveInvitedUser(): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('u.invitationToken IS NOT NULL')
            ->andWhere('u.invitationExpiresAt IS NOT NULL')
            ->andWhere('u.invitationExpiresAt > :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countActiveUsersByRoleId(int $roleId): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.roleId = :roleId')
            ->andWhere('u.isActive = :active')
            ->setParameter('roleId', $roleId)
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
