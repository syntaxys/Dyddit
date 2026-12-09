<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Service\TimeEntryReportExporter;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingHelper;

#[Route('/time-tracking/tasks/{id}/report')]
#[IsGranted('ROLE_USER')]
class TaskReportController extends AbstractController
{
    #[Route('', name: 'app_tt_task_report', requirements: array('id' => '\d+'), methods: array('GET'))]
    public function download(
        int $id,
        Request $request,
        TaskRepository $taskRepository,
        CustomerRepository $customerRepository,
        TimeEntryRepository $timeEntryRepository,
        TimeTrackingHelper $helper,
        TimeEntryReportExporter $exporter,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        if ($user->isSuperAdmin()) {
            throw $this->createAccessDeniedException('Super-Admins do not access business data.');
        }

        $task = $taskRepository->find($id);
        if (!$task instanceof Task) {
            throw $this->createNotFoundException('Task not found.');
        }

        $isAdmin = $user->isAdmin();
        if ($isAdmin) {
            if ($customerRepository->getAccessLevel($task->getProject()->getCustomer(), $user) === null) {
                throw $this->createAccessDeniedException('Access denied.');
            }
        } elseif (!$taskRepository->isAssignedToMember($task, $user)) {
            throw $this->createAccessDeniedException('Task is not assigned to you.');
        }

        $format = strtolower(trim((string) $request->query->get('format', 'pdf')));
        if (!in_array($format, array('pdf', 'xlsx', 'ods'), true)) {
            $format = 'pdf';
        }

        $rawFrom = trim((string) $request->query->get('from', ''));
        $rawTo = trim((string) $request->query->get('to', ''));
        $onlyOpen = $request->query->get('only_open') === '1';

        $fromDate = $rawFrom !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $rawFrom) : null;
        $toDate = $rawTo !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $rawTo) : null;

        $qb = $timeEntryRepository->createQueryBuilder('e')
            ->where('e.task = :task')
            ->setParameter('task', $task)
            ->orderBy('e.workDate', SortDirection::Ascending)
            ->addOrderBy('e.startTime', SortDirection::Ascending)
            ->addOrderBy('e.id', SortDirection::Ascending);

        if (!$isAdmin) {
            $qb->andWhere('e.user = :user')->setParameter('user', $user);
        }
        if ($fromDate instanceof \DateTimeImmutable) {
            $qb->andWhere('e.workDate >= :fromDate')->setParameter('fromDate', $fromDate);
        }
        if ($toDate instanceof \DateTimeImmutable) {
            $qb->andWhere('e.workDate <= :toDate')->setParameter('toDate', $toDate);
        }
        if ($onlyOpen) {
            if ($isAdmin) {
                $qb->andWhere('e.customerBilledAt IS NULL');
            } else {
                $qb->andWhere('e.memberPaidAt IS NULL');
            }
        }

        /** @var list<TimeEntry> $entries */
        $entries = $qb->getQuery()->getResult();
        $conditions = $helper->resolveTaskConditions($task);
        $locale = $user->getPreferredLocale();

        $formattedFrom = ($fromDate instanceof \DateTimeImmutable) ? $fromDate->format($conditions['date_format']) : null;
        $formattedTo = ($toDate instanceof \DateTimeImmutable) ? $toDate->format($conditions['date_format']) : null;

        if ($format === 'pdf') {
            return $exporter->exportPdf($task, $entries, $conditions, $isAdmin, $locale, $formattedFrom, $formattedTo);
        }

        return $exporter->exportSpreadsheet($task, $entries, $conditions, $isAdmin, $format, $locale, $formattedFrom, $formattedTo);
    }
}
