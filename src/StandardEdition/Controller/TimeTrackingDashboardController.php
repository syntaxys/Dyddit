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
use Syntaxys\Dyddit\StandardEdition\Repository\ProjectRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingHelper;

#[Route('/time-tracking')]
#[IsGranted('ROLE_USER')]
class TimeTrackingDashboardController extends AbstractController
{
    #[Route('', name: 'app_tt_dashboard', methods: array('GET', 'POST'))]
    public function index(
        Request $request,
        ProjectRepository $projectRepository,
        CustomerRepository $customerRepository,
        TaskRepository $taskRepository,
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

        $isAdmin = $user->isAdmin();
        $locale = $user->getPreferredLocale();
        $level3Singular = $labelProvider->getHierarchyLabel('level3_singular');

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('tt_dashboard_entry', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $task = $taskRepository->find((int) $request->request->get('task_id', 0));
            if (!$task instanceof Task) {
                throw $this->createNotFoundException('Task not found.');
            }

            $allowed = $isAdmin
                ? $customerRepository->canWrite($task->getProject()->getCustomer(), $user)
                : $taskRepository->isAssignedToMember($task, $user);

            if (!$allowed) {
                throw $this->createAccessDeniedException('Access denied.');
            }

            if (!$task->isOpen()) {
                $this->addFlash('error', $translator->trans('tt.entries.task_closed', array('%label%' => $level3Singular), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_dashboard');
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
            $workDate = \DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $request->request->get('work_date', '')));
            $description = trim((string) $request->request->get('description', ''));

            if ($minutes === null) {
                $this->addFlash('error', $translator->trans('tt.entries.invalid_duration', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_dashboard');
            }
            if (!$workDate instanceof \DateTimeImmutable || $description === '') {
                $this->addFlash('error', $translator->trans('tt.entries.missing_fields', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_dashboard');
            }

            $entry = new TimeEntry($task, $user, $workDate, $minutes, $description);
            $entry->setStartTime($startTime);
            $entry->setBillable($isAdmin ? $request->request->has('billable') : $conditions['billable_default']);
            $entry->setAppliedHourlyRate($conditions['rate']);
            $entry->setAppliedCurrency($conditions['currency']);

            $timeEntryRepository->save($entry);
            $this->addFlash('success', $translator->trans('tt.entries.created', array(), 'timetracking', $locale));
            return $this->redirectToRoute('app_tt_dashboard');
        }
        $tasks = $isAdmin
            ? $taskRepository->findAccessibleForAdmin($user)
            : $taskRepository->findAssignedToMember($user);

        $openTasks = array();
        $projectsMap = array();
        $taskRoundingMap = array();
        foreach ($tasks as $t) {
            if ($t->isOpen() && (!$isAdmin || $customerRepository->canWrite($t->getProject()->getCustomer(), $user))) {
                $openTasks[] = $t;
                $pid = $t->getProject()->getId();
                $projectsMap[$pid] = $t->getProject();
                $taskRoundingMap[$t->getId()] = $helper->resolveTaskConditions($t)['rounding_minutes'];
            }
        }

        $taskIds = array_values(array_filter(array_map(static fn (Task $t): ?int => $t->getId(), $tasks)));
        $entriesByTask = $timeEntryRepository->findGroupedByTaskIds($taskIds, $isAdmin ? null : $user);

        $entriesByProject = array();
        $formattedDurations = array();
        $timeRanges = array();
        $dateFormats = array();

        foreach ($entriesByTask as $tid => $taskEntries) {
            foreach ($taskEntries as $entry) {
                $proj = $entry->getTask()->getProject();
                $pid = $proj->getId();
                if (!isset($entriesByProject[$pid])) {
                    $entriesByProject[$pid] = array(
                        'project' => $proj,
                        'entries' => array(),
                    );
                }
                $entriesByProject[$pid]['entries'][] = $entry;
                $cond = $helper->resolveTaskConditions($entry->getTask());
                $formattedDurations[$entry->getId()] = $helper->formatDuration($entry->getDurationMinutes(), $cond['duration_format']);
                $timeRanges[$entry->getId()] = $helper->formatTimeRange($entry->getStartTime(), $entry->getDurationMinutes());
                $dateFormats[$entry->getId()] = $cond['date_format'];
            }
        }

        foreach ($entriesByProject as $pid => $group) {
            usort(
                $group['entries'],
                static fn (TimeEntry $a, TimeEntry $b): int => array($b->getWorkDate()->format('Y-m-d'), $b->getId()) <=> array($a->getWorkDate()->format('Y-m-d'), $a->getId())
            );
            $entriesByProject[$pid]['entries'] = array_slice($group['entries'], 0, 5);
        }

        return $this->render('time_tracking/dashboard.html.twig', array(
            'is_admin_view' => $isAdmin,
            'project_groups' => array_values($entriesByProject),
            'selectable_projects' => array_values($projectsMap),
            'open_tasks' => $openTasks,
            'task_rounding_map' => $taskRoundingMap,
            'formatted_durations' => $formattedDurations,
            'time_ranges' => $timeRanges,
            'date_formats' => $dateFormats,
            'today_iso' => (new \DateTimeImmutable())->format('Y-m-d'),
            'active_nav' => 'tt_dashboard',
        ));
    }
}
