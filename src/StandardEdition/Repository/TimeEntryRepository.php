<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Project;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

/**
 * @extends ServiceEntityRepository<TimeEntry>
 */
class TimeEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TimeEntry::class);
    }

    public function save(TimeEntry $entry, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entry);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(TimeEntry $entry, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entry);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param list<int> $taskIds
     * @return array<int, list<TimeEntry>>
     */
    public function findGroupedByTaskIds(array $taskIds, ?User $onlyUser = null): array
    {
        if (empty($taskIds)) {
            return array();
        }

        $qb = $this->createQueryBuilder('e')
            ->where('e.task IN (:taskIds)')
            ->setParameter('taskIds', $taskIds)
            ->orderBy('e.workDate', SortDirection::Descending)
            ->addOrderBy('e.id', SortDirection::Descending);

        if ($onlyUser instanceof User) {
            $qb->andWhere('e.user = :user')
                ->setParameter('user', $onlyUser);
        }

        $grouped = array();
        foreach ($qb->getQuery()->getResult() as $entry) {
            $tid = $entry->getTask()->getId();
            if (!isset($grouped[$tid])) {
                $grouped[$tid] = array();
            }
            $grouped[$tid][] = $entry;
        }

        return $grouped;
    }

    /**
     * @return array{minutes: int, amount: float}
     */
    public function getTaskConsumption(Task $task): array
    {
        $entries = $this->findBy(array('task' => $task));
        $minutes = 0;
        $amount = 0.0;

        foreach ($entries as $entry) {
            $minutes += $entry->getDurationMinutes();
            $amount += $entry->getCalculatedAmount();
        }

        return array(
            'minutes' => $minutes,
            'amount' => round($amount, 2),
        );
    }

    /**
     * @return array{minutes: int, amount: float}
     */
    public function getProjectConsumption(Project $project): array
    {
        $entries = $this->createQueryBuilder('e')
            ->innerJoin('e.task', 't')
            ->where('t.project = :project')
            ->setParameter('project', $project)
            ->getQuery()
            ->getResult();

        $minutes = 0;
        $amount = 0.0;

        foreach ($entries as $entry) {
            $minutes += $entry->getDurationMinutes();
            $amount += $entry->getCalculatedAmount();
        }

        return array(
            'minutes' => $minutes,
            'amount' => round($amount, 2),
        );
    }
}
