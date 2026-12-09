<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Project;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    public function save(Project $project, bool $flush = true): void
    {
        $this->getEntityManager()->persist($project);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return list<Project>
     */
    public function findAccessibleForAdmin(User $admin, ?int $filterCustomerId = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->innerJoin('p.customer', 'c')
            ->leftJoin('c.shares', 's')
            ->where('c.owner = :admin OR s.sharedWith = :admin')
            ->setParameter('admin', $admin)
            ->distinct()
            ->orderBy('c.name', SortDirection::Ascending)
            ->addOrderBy('p.name', SortDirection::Ascending);

        if ($filterCustomerId !== null && $filterCustomerId > 0) {
            $qb->andWhere('c.id = :customerId')
                ->setParameter('customerId', $filterCustomerId);
        }

        return $qb->getQuery()->getResult();
    }
}
