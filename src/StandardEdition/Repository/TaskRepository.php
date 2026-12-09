<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function save(Task $task, bool $flush = true): void
    {
        $this->getEntityManager()->persist($task);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return list<Task>
     */
    public function findAccessibleForAdmin(User $admin, ?int $filterProjectId = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->innerJoin('t.project', 'p')
            ->innerJoin('p.customer', 'c')
            ->leftJoin('c.shares', 's')
            ->where('c.owner = :admin OR s.sharedWith = :admin')
            ->setParameter('admin', $admin)
            ->distinct()
            ->orderBy('c.name', SortDirection::Ascending)
            ->addOrderBy('p.name', SortDirection::Ascending)
            ->addOrderBy('t.name', SortDirection::Ascending);

        if ($filterProjectId !== null && $filterProjectId > 0) {
            $qb->andWhere('p.id = :projectId')
                ->setParameter('projectId', $filterProjectId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Returns all tasks explicitly assigned to the given member (including completed tasks).
     *
     * @return list<Task>
     */
    public function findAssignedToMember(User $member): array
    {
        return $this->createQueryBuilder('t')
            ->innerJoin('t.assignments', 'a')
            ->innerJoin('t.project', 'p')
            ->innerJoin('p.customer', 'c')
            ->where('a.member = :member')
            ->setParameter('member', $member)
            ->orderBy('c.name', SortDirection::Ascending)
            ->addOrderBy('p.name', SortDirection::Ascending)
            ->addOrderBy('t.name', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function isAssignedToMember(Task $task, User $member): bool
    {
        foreach ($task->getAssignments() as $assignment) {
            if ($assignment->getMember()->getId() === $member->getId()) {
                return true;
            }
        }

        return false;
    }
}
