<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Mapping as ORM;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\ActivityLog;

/**
 * @extends ServiceEntityRepository<ActivityLog>
 */
class ActivityLogRepository extends ServiceEntityRepository
{
    private const MAX_ENTRIES = 100;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActivityLog::class);
    }

    /**
     * @param array<string, string> $context
     */
    public function record(string $eventKey, array $context = array()): void
    {
        $em = $this->getEntityManager();
        $entry = new ActivityLog($eventKey, $context);
        $em->persist($entry);
        $em->flush();

        $this->pruneOldEntries();
    }

    /**
     * @return list<ActivityLog>
     */
    public function findLatest(int $limit = 8): array
    {
        return $this->createQueryBuilder('a')
            ->orderBy('a.id', SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    private function pruneOldEntries(): void
    {
        $conn = $this->getEntityManager()->getConnection();
        $cutoffId = $conn->fetchOne(
            'SELECT id FROM dyddit_activity_log ORDER BY id SortDirection::Descending LIMIT 1 OFFSET ' . (self::MAX_ENTRIES - 1)
        );

        if ($cutoffId !== false && $cutoffId !== null) {
            $conn->executeStatement('DELETE FROM dyddit_activity_log WHERE id < :cutoff', array(
                'cutoff' => (int) $cutoffId,
            ));
        }
    }
}
