<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller\Traits;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingHelper;

trait TaskTimeEntryActionsTrait
{
    private function handleEntryPostAction(
        string $action,
        Request $request,
        User $user,
        int $filterProjectId,
        string $level3Singular,
        string $locale,
        TaskRepository $taskRepository,
        CustomerRepository $customerRepository,
        TimeEntryRepository $timeEntryRepository,
        TimeTrackingHelper $helper,
        TranslatorInterface $translator,
    ): ?Response {
        if ($action !== 'add_entry') {
            return null;
        }

        $task = $taskRepository->find((int) $request->request->get('task_id', 0));
        if (!$task instanceof Task) {
            throw $this->createNotFoundException('Task not found.');
        }

        $isAdmin = $user->isAdmin();
        $allowed = $isAdmin
            ? $customerRepository->canWrite($task->getProject()->getCustomer(), $user)
            : $taskRepository->isAssignedToMember($task, $user);

        if (!$allowed) {
            throw $this->createAccessDeniedException('Access denied.');
        }

        if (!$task->isOpen()) {
            $this->addFlash('error', $translator->trans('tt.entries.task_closed', array('%label%' => $level3Singular), 'timetracking', $locale));
            return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
        }

        $conditions = $helper->resolveTaskConditions($task);
        $startTime = $helper->normalizeTimeInput((string) $request->request->get('start_time', ''));
        $endTime = $helper->normalizeTimeInput((string) $request->request->get('end_time', ''));
        $minutes = $helper->resolveEntryMinutes(
            (string) $request->request->get('duration', ''),
            $startTime,
            $endTime,
            $conditions['rounding_minutes']
        );
        if ($minutes === null) {
            $this->addFlash('error', $translator->trans('tt.entries.invalid_duration', array(), 'timetracking', $locale));
            return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
        }

        $workDate = $this->parseDate((string) $request->request->get('work_date', ''));
        $description = trim((string) $request->request->get('description', ''));
        if ($workDate === null || $description === '') {
            $this->addFlash('error', $translator->trans('tt.entries.missing_fields', array(), 'timetracking', $locale));
            return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
        }

        $entry = new TimeEntry($task, $user, $workDate, $minutes, $description);
        $entry->setStartTime($startTime);
        $entry->setBillable($isAdmin ? $request->request->has('billable') : $conditions['billable_default']);
        $entry->setAppliedHourlyRate($conditions['rate']);
        $entry->setAppliedCurrency($conditions['currency']);

        $timeEntryRepository->save($entry);
        $this->addFlash('success', $translator->trans('tt.entries.created', array(), 'timetracking', $locale));
        return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
    }

    private function parseOptionalDecimal(string $rawInput): float|false|null
    {
        $normalized = str_replace(',', '.', trim($rawInput));
        if ($normalized === '') {
            return null;
        }
        if (!is_numeric($normalized) || (float) $normalized < 0) {
            return false;
        }

        return round((float) $normalized, 2);
    }

    private function parseDate(string $rawDate): ?\DateTimeImmutable
    {
        $trimmed = trim($rawDate);
        if ($trimmed === '') {
            return null;
        }

        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
        return $dt instanceof \DateTimeImmutable ? $dt : null;
    }
}
