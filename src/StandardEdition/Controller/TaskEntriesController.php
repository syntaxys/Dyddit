<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingHelper;

#[Route('/time-tracking/tasks/{id}/entries')]
#[IsGranted('ROLE_USER')]
class TaskEntriesController extends AbstractController
{
    #[Route('', name: 'app_tt_task_entries', requirements: array('id' => '\d+'), methods: array('GET', 'POST'))]
    public function index(
        int $id,
        Request $request,
        TaskRepository $taskRepository,
        CustomerRepository $customerRepository,
        TimeEntryRepository $timeEntryRepository,
        TimeTrackingHelper $helper,
        RoleLabelProvider $labelProvider,
        TranslatorInterface $translator,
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
        $canWrite = false;
        if ($isAdmin) {
            $accessLevel = $customerRepository->getAccessLevel($task->getProject()->getCustomer(), $user);
            if ($accessLevel === null) {
                throw $this->createAccessDeniedException('Access denied.');
            }
            $canWrite = $customerRepository->canWrite($task->getProject()->getCustomer(), $user);
        } else {
            if (!$taskRepository->isAssignedToMember($task, $user)) {
                throw $this->createAccessDeniedException('Task is not assigned to you.');
            }
            $canWrite = true;
        }

        $locale = $user->getPreferredLocale();
        $level3Singular = $labelProvider->getHierarchyLabel('level3_singular');
        $conditions = $helper->resolveTaskConditions($task);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('tt_task_entries_' . $task->getId(), (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', '');

            if ($action === 'add_entry') {
                if (!$canWrite || !$task->isOpen()) {
                    $this->addFlash('error', $translator->trans('tt.entries.task_closed', array('%label%' => $level3Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
                }

                $startTime = $helper->normalizeTimeInput((string) $request->request->get('start_time', ''));
                $endTime = $helper->normalizeTimeInput((string) $request->request->get('end_time', ''));
                $minutes = $helper->resolveEntryMinutes(
                    (string) $request->request->get('duration', ''),
                    $startTime,
                    $endTime,
                    $conditions['rounding_minutes']
                );
                $workDate = \DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $request->request->get('work_date', '')));
                $description = trim((string) $request->request->get('description', ''));

                if ($minutes === null) {
                    $this->addFlash('error', $translator->trans('tt.entries.invalid_duration', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
                }
                if (!$workDate instanceof \DateTimeImmutable || $description === '') {
                    $this->addFlash('error', $translator->trans('tt.entries.missing_fields', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
                }

                $entry = new TimeEntry($task, $user, $workDate, $minutes, $description);
                $entry->setStartTime($startTime);
                $entry->setBillable($isAdmin ? $request->request->has('billable') : $conditions['billable_default']);
                $entry->setAppliedHourlyRate($conditions['rate']);
                $entry->setAppliedCurrency($conditions['currency']);

                $timeEntryRepository->save($entry);
                $this->addFlash('success', $translator->trans('tt.entries.created', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
            }
            if ($action === 'move_entry') {
                $entry = $timeEntryRepository->find((int) $request->request->get('entry_id', 0));
                $targetTask = $taskRepository->find((int) $request->request->get('target_task_id', 0));
                if (!$entry instanceof TimeEntry || !$targetTask instanceof Task || $entry->getTask()->getId() !== $task->getId()) {
                    throw $this->createNotFoundException('Entry or target task not found.');
                }

                $allowed = $isAdmin
                    ? ($canWrite && $customerRepository->canWrite($targetTask->getProject()->getCustomer(), $user))
                    : ($entry->getUser()->getId() === $user->getId() && $taskRepository->isAssignedToMember($targetTask, $user));

                if (!$allowed) {
                    throw $this->createAccessDeniedException('Move denied.');
                }
                if (!$targetTask->isOpen()) {
                    $this->addFlash('error', $translator->trans('tt.entries.task_closed', array('%label%' => $level3Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
                }

                $newCond = $helper->resolveTaskConditions($targetTask);
                $entry->setTask($targetTask);
                $entry->setAppliedHourlyRate($newCond['rate']);
                $entry->setAppliedCurrency($newCond['currency']);

                $timeEntryRepository->save($entry);
                $this->addFlash('success', $translator->trans('tt.entries.moved', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
            }

            if ($action === 'toggle_billed' && $isAdmin && $canWrite) {
                $entry = $timeEntryRepository->find((int) $request->request->get('entry_id', 0));
                if ($entry instanceof TimeEntry && $entry->getTask()->getId() === $task->getId()) {
                    $entry->setCustomerBilledAt($entry->isCustomerBilled() ? null : new \DateTimeImmutable());
                    $timeEntryRepository->save($entry);
                    $this->addFlash('success', $translator->trans('tt.entries.billed_updated', array(), 'timetracking', $locale));
                }
                return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
            }

            if ($action === 'toggle_member_paid' && !$isAdmin) {
                $entry = $timeEntryRepository->find((int) $request->request->get('entry_id', 0));
                if ($entry instanceof TimeEntry && $entry->getTask()->getId() === $task->getId() && $entry->getUser()->getId() === $user->getId()) {
                    $entry->setMemberPaidAt($entry->isMemberPaid() ? null : new \DateTimeImmutable());
                    $timeEntryRepository->save($entry);
                    $this->addFlash('success', $translator->trans('tt.entries.paid_updated', array(), 'timetracking', $locale));
                }
                return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
            }

            if ($action === 'update_entry') {
                $entry = $timeEntryRepository->find((int) $request->request->get('entry_id', 0));
                if (!$entry instanceof TimeEntry || $entry->getTask()->getId() !== $task->getId()) {
                    throw $this->createNotFoundException('Entry not found.');
                }

                $allowed = $isAdmin
                    ? $canWrite
                    : ($task->isOpen() && $entry->getUser()->getId() === $user->getId());

                if (!$allowed) {
                    throw $this->createAccessDeniedException('Edit denied.');
                }

                $startTime = $helper->normalizeTimeInput((string) $request->request->get('start_time', ''));
                $endTime = $helper->normalizeTimeInput((string) $request->request->get('end_time', ''));
                $minutes = $helper->resolveEntryMinutes(
                    (string) $request->request->get('duration', ''),
                    $startTime,
                    $endTime,
                    $conditions['rounding_minutes']
                );
                $workDate = \DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $request->request->get('work_date', '')));
                $description = trim((string) $request->request->get('description', ''));

                if ($minutes === null) {
                    $this->addFlash('error', $translator->trans('tt.entries.invalid_duration', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
                }
                if (!$workDate instanceof \DateTimeImmutable || $description === '') {
                    $this->addFlash('error', $translator->trans('tt.entries.missing_fields', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
                }

                $entry->setWorkDate($workDate);
                $entry->setStartTime($startTime);
                $entry->setDurationMinutes($minutes);
                $entry->setDescription($description);
                if ($isAdmin) {
                    $entry->setBillable($request->request->has('billable'));
                }

                $timeEntryRepository->save($entry);
                $this->addFlash('success', $translator->trans('tt.entries.updated', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
            }

            if ($action === 'delete_entry') {
                $entry = $timeEntryRepository->find((int) $request->request->get('entry_id', 0));
                if (!$entry instanceof TimeEntry || $entry->getTask()->getId() !== $task->getId()) {
                    throw $this->createNotFoundException('Entry not found.');
                }

                $allowed = $isAdmin
                    ? $canWrite
                    : ($task->isOpen() && $entry->getUser()->getId() === $user->getId());

                if (!$allowed) {
                    throw $this->createAccessDeniedException('Delete denied.');
                }

                $timeEntryRepository->remove($entry);
                $this->addFlash('success', $translator->trans('tt.entries.deleted', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_task_entries', array('id' => $task->getId()));
            }
        }

        $entries = $isAdmin
            ? $timeEntryRepository->findBy(array('task' => $task), array('workDate' => 'DESC', 'id' => 'DESC'))
            : $timeEntryRepository->findBy(array('task' => $task, 'user' => $user), array('workDate' => 'DESC', 'id' => 'DESC'));

        $allTasks = $isAdmin
            ? $taskRepository->findAccessibleForAdmin($user)
            : $taskRepository->findAssignedToMember($user);

        $movableTasks = array_values(array_filter(
            $allTasks,
            static fn (Task $t): bool => $t->isOpen() && (!$isAdmin || $customerRepository->canWrite($t->getProject()->getCustomer(), $user))
        ));

        $formattedDurations = array();
        $timeRanges = array();
        $totalMinutes = 0;
        foreach ($entries as $entry) {
            $formattedDurations[$entry->getId()] = $helper->formatDuration($entry->getDurationMinutes(), $conditions['duration_format']);
            $timeRanges[$entry->getId()] = $helper->formatTimeRange($entry->getStartTime(), $entry->getDurationMinutes());
            $totalMinutes += $entry->getDurationMinutes();
        }

        $consumption = $timeEntryRepository->getTaskConsumption($task);
        $budget = $isAdmin
            ? $helper->buildBudgetProgress($task->getBudgetType(), $task->getBudgetValue(), $consumption['minutes'], $consumption['amount'], $conditions['currency'])
            : array('has_budget' => false);

        $endTimes = array();
        $hhmmDurations = array();
        foreach ($entries as $entry) {
            $mins = $entry->getDurationMinutes();
            $hhmmDurations[$entry->getId()] = sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            $range = $timeRanges[$entry->getId()] ?? null;
            $endTimes[$entry->getId()] = $range !== null ? explode('–', $range)[1] : '';
        }

        return $this->render('time_tracking/task_entries.html.twig', array(
            'task' => $task,
            'entries' => $entries,
            'formatted_durations' => $formattedDurations,
            'time_ranges' => $timeRanges,
            'total_duration_formatted' => $helper->formatDuration($totalMinutes, $conditions['duration_format']),
            'movable_tasks' => $movableTasks,
            'conditions' => $conditions,
            'budget' => $budget,
            'is_admin_view' => $isAdmin,
            'can_write' => $canWrite,
            'today_iso' => (new \DateTimeImmutable())->format('Y-m-d'),
            'active_nav' => 'tt_tasks',
            'end_times' => $endTimes,
            'hhmm_durations' => $hhmmDurations,
            ));
    }
}
