<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Customer;
use Syntaxys\Dyddit\StandardEdition\Entity\CustomerShare;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

/**
 * @extends ServiceEntityRepository<Customer>
 */
class CustomerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Customer::class);
    }

    public function save(Customer $customer, bool $flush = true): void
    {
        $this->getEntityManager()->persist($customer);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Customer $customer, bool $flush = true): void
    {
        $this->getEntityManager()->remove($customer);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Returns all customers owned by or shared with the given admin.
     *
     * @return list<Customer>
     */
    public function findAccessibleForAdmin(User $admin, bool $includeArchived = true): array
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.shares', 's')
            ->where('c.owner = :admin OR s.sharedWith = :admin')
            ->setParameter('admin', $admin)
            ->distinct()
            ->orderBy('c.isArchived', SortDirection::Ascending)
            ->addOrderBy('c.name', SortDirection::Ascending);

        if (!$includeArchived) {
            $qb->andWhere('c.isArchived = :archived')
                ->setParameter('archived', false);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return 'owner'|'write'|'read'|null
     */
    public function getAccessLevel(Customer $customer, User $admin): ?string
    {
        if ($customer->getOwner()->getId() === $admin->getId()) {
            return 'owner';
        }

        foreach ($customer->getShares() as $share) {
            if ($share->getSharedWith()->getId() === $admin->getId()) {
                return $share->isWritable() ? CustomerShare::PERMISSION_WRITE : CustomerShare::PERMISSION_READ;
            }
        }

        return null;
    }

    public function canWrite(Customer $customer, User $admin): bool
    {
        $level = $this->getAccessLevel($customer, $admin);
        return $level === 'owner' || $level === CustomerShare::PERMISSION_WRITE;
    }
}
