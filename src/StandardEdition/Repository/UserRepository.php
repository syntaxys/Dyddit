<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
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

