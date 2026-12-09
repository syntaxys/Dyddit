<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Symfony\Bundle\SecurityBundle\Security;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\ActivityLogRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\ProjectRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;

class ActivityFeedProvider
{
    public function __construct(
        private readonly Security $security,
        private readonly ActivityLogRepository $activityLogRepository,
        private readonly ProjectRepository $projectRepository,
        private readonly TaskRepository $taskRepository,
        private readonly TimeEntryRepository $timeEntryRepository,
        private readonly TimeTrackingSettingsProvider $settingsProvider,
        private readonly TimeTrackingHelper $helper,
    ) {
    }

    /**
     * @return array{
     *     role_type: 'guest'|'super_admin'|'admin'|'member',
     *     system_events: list<array{key: string, params: array<string, string>, created_at: \DateTimeImmutable}>,
     *     budget_warnings: list<array{type: 'project'|'task', id: int, title: string, subtitle: string, percent: int, state: 'warn'|'over'}>,
     *     recent_entries: list<array{task_id: int, task_name: string, project_name: string, user_name: string, duration: string, date: string}>,
     *     member_stats: array{week_duration: string, open_tasks: int}
     * }
     */
    public function getFeedForCurrentUser(): array
    {
        $empty = array(
            'role_type' => 'guest',
            'system_events' => array(),
            'budget_warnings' => array(),
            'recent_entries' => array(),
            'member_stats' => array('week_duration' => '0,00 h', 'open_tasks' => 0),
        );

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return $empty;
        }

        if ($user->isSuperAdmin()) {
            $events = array();
            foreach ($this->activityLogRepository->findLatest(8) as $log) {
                $events[] = array(
                    'key' => $log->getEventKey(),
                    'params' => $log->getContext(),
                    'created_at' => $log->getCreatedAt(),
                );
            }
            $empty['role_type'] = 'super_admin';
            $empty['system_events'] = $events;
            return $empty;
        }

        if ($user->isAdmin()) {
            $empty['role_type'] = 'admin';
            $baseSettings = $this->settingsProvider->getForAdmin($user);

            $warnings = array();
            foreach ($this->projectRepository->findAccessibleForAdmin($user) as $project) {
                if ($project->isArchived() || !$project->hasBudget()) {
                    continue;
                }
                $cust = $project->getCustomer();
                $ownerSettings = ($cust->getOwner()->getId() === $user->getId())
                    ? $baseSettings
                    : $this->settingsProvider->getForAdmin($cust->getOwner());
                $currency = $project->getCurrency() ?? $cust->getCurrency() ?? $ownerSettings['currency'];

                $consumption = $this->timeEntryRepository->getProjectConsumption($project);
                $progress = $this->helper->buildBudgetProgress(
                    $project->getBudgetType(),
                    $project->getBudgetValue(),
                    $consumption['minutes'],
                    $consumption['amount'],
                    $currency
                );
                if ($progress['has_budget'] && $progress['state'] !== 'ok') {
                    $warnings[] = array(
                        'type' => 'project',
                        'id' => (int) $project->getId(),
                        'title' => $project->getName(),
                        'subtitle' => $cust->getName(),
                        'percent' => $progress['percent'],
                        'state' => $progress['state'],
                    );
                }
            }

            $tasks = $this->taskRepository->findAccessibleForAdmin($user);
            foreach ($tasks as $task) {
                if (!$task->isOpen() || !$task->hasBudget()) {
                    continue;
                }
                $cond = $this->helper->resolveTaskConditions($task);
                $consumption = $this->timeEntryRepository->getTaskConsumption($task);
                $progress = $this->helper->buildBudgetProgress(
                    $task->getBudgetType(),
                    $task->getBudgetValue(),
                    $consumption['minutes'],
                    $consumption['amount'],
                    $cond['currency']
                );
                if ($progress['has_budget'] && $progress['state'] !== 'ok') {
                    $warnings[] = array(
                        'type' => 'task',
                        'id' => (int) $task->getId(),
                        'title' => $task->getName(),
                        'subtitle' => $task->getProject()->getCustomer()->getName() . ' › ' . $task->getProject()->getName(),
                        'percent' => $progress['percent'],
                        'state' => $progress['state'],
                    );
                }
            }

            usort($warnings, static fn (array $a, array $b): int => $b['percent'] <=> $a['percent']);
            $empty['budget_warnings'] = array_slice($warnings, 0, 5);

            $taskIds = array_values(array_filter(array_map(static fn (Task $t): ?int => $t->getId(), $tasks)));
            if (!empty($taskIds)) {
                $recent = $this->timeEntryRepository->createQueryBuilder('e')
                    ->where('e.task IN (:taskIds)')
                    ->setParameter('taskIds', $taskIds)
                    ->orderBy('e.id', SortDirection::Descending)
                    ->setMaxResults(5)
                    ->getQuery()
                    ->getResult();

                foreach ($recent as $entry) {
                    /** @var TimeEntry $entry */
                    $cond = $this->helper->resolveTaskConditions($entry->getTask());
                    $empty['recent_entries'][] = array(
                        'task_id' => (int) $entry->getTask()->getId(),
                        'task_name' => $entry->getTask()->getName(),
                        'project_name' => $entry->getTask()->getProject()->getName(),
                        'user_name' => $entry->getUser()->getDisplayName(),
                        'duration' => $this->helper->formatDuration($entry->getDurationMinutes(), $cond['duration_format']),
                        'date' => $entry->getWorkDate()->format($cond['date_format']),
                    );
                }
            }

            return $empty;
        }

        // Member (ROLE_USER)
        $empty['role_type'] = 'member';
        $assignedTasks = $this->taskRepository->findAssignedToMember($user);
        $openCount = 0;
        $durationFormat = 'decimal';
        foreach ($assignedTasks as $t) {
            if ($t->isOpen()) {
                $openCount++;
                $durationFormat = $this->helper->resolveTaskConditions($t)['duration_format'];
            }
        }

        $monday = (new \DateTimeImmutable('monday this week'))->setTime(0, 0);
        $weekEntries = $this->timeEntryRepository->createQueryBuilder('e')
            ->where('e.user = :user')
            ->andWhere('e.workDate >= :monday')
            ->setParameter('user', $user)
            ->setParameter('monday', $monday)
            ->getQuery()
            ->getResult();

        $weekMinutes = 0;
        foreach ($weekEntries as $we) {
            /** @var TimeEntry $we */
            $weekMinutes += $we->getDurationMinutes();
        }

        $empty['member_stats'] = array(
            'week_duration' => $this->helper->formatDuration($weekMinutes, $durationFormat),
            'open_tasks' => $openCount,
        );

        return $empty;
    }
}
