<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Controller\Traits\TaskTimeEntryActionsTrait;
use Syntaxys\Dyddit\StandardEdition\Entity\Project;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TaskAssignment;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\ProjectRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingHelper;

#[Route('/time-tracking/tasks')]
#[IsGranted('ROLE_USER')]
class TaskController extends AbstractController
{
    use TaskTimeEntryActionsTrait;

    #[Route('', name: 'app_tt_tasks', methods: array('GET', 'POST'))]
    public function index(
        Request $request,
        TaskRepository $taskRepository,
        ProjectRepository $projectRepository,
        CustomerRepository $customerRepository,
        TimeEntryRepository $timeEntryRepository,
        UserRepository $userRepository,
        TimeTrackingHelper $helper,
        RoleLabelProvider $labelProvider,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        if ($user->isSuperAdmin()) {
            throw $this->createAccessDeniedException('Super-Admins do not access business data.');
        }

        $isAdmin = $user->isAdmin();
        $locale = $user->getPreferredLocale();
        $level2Singular = $labelProvider->getHierarchyLabel('level2_singular');
        $level3Singular = $labelProvider->getHierarchyLabel('level3_singular');

        $accessibleProjects = $isAdmin ? $projectRepository->findAccessibleForAdmin($user) : array();
        $writableProjects = $isAdmin ? array_values(array_filter(
            $accessibleProjects,
            static fn (Project $p): bool => !$p->isArchived() && $customerRepository->canWrite($p->getCustomer(), $user)
        )) : array();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('tt_tasks', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', '');
            $filterProjectId = (int) $request->query->get('project', 0);

            $entryResponse = $this->handleEntryPostAction(
                $action,
                $request,
                $user,
                $filterProjectId,
                $level3Singular,
                $locale,
                $taskRepository,
                $customerRepository,
                $timeEntryRepository,
                $helper,
                $translator
            );
            if ($entryResponse instanceof Response) {
                return $entryResponse;
            }

            if (!$isAdmin) {
                throw $this->createAccessDeniedException('Admin access required.');
            }

            if ($action === 'create' || $action === 'update') {
                $isUpdate = ($action === 'update');
                $task = $isUpdate ? $this->findTaskOrFail($request, $taskRepository) : null;
                if ($task instanceof Task && !$customerRepository->canWrite($task->getProject()->getCustomer(), $user)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }

                $project = $projectRepository->find((int) $request->request->get('project_id', 0));
                if (!$project instanceof Project || !$customerRepository->canWrite($project->getCustomer(), $user)) {
                    $this->addFlash('error', $translator->trans('tt.tasks.invalid_project', array('%label%' => $level2Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
                }

                $name = trim((string) $request->request->get('name', ''));
                if ($name === '') {
                    $this->addFlash('error', $translator->trans('tt.tasks.name_required', array('%label%' => $level3Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
                }

                $rate = $this->parseOptionalDecimal((string) $request->request->get('hourly_rate', ''));
                $budgetValue = $this->parseOptionalDecimal((string) $request->request->get('budget_value', ''));
                if ($rate === false || $budgetValue === false) {
                    $this->addFlash('error', $translator->trans('tt.settings.invalid_rate', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
                }

                $task = $task ?? new Task($project);
                $task->setProject($project);
                $task->setName($name);
                $task->setDescription((string) $request->request->get('description', ''));
                if ($isUpdate) {
                    $task->setStatus((string) $request->request->get('status', Task::STATUS_OPEN));
                }
                $budgetType = (string) $request->request->get('budget_type', '');
                $task->setBudgetType($budgetType !== '' ? $budgetType : null);
                $task->setBudgetValue($budgetValue);
                $task->setHourlyRate($rate);
                $task->setCurrency((string) $request->request->get('currency', ''));

                $taskRepository->save($task);
                $this->addFlash('success', $translator->trans($isUpdate ? 'tt.tasks.updated' : 'tt.tasks.created', array('%label%' => $level3Singular), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
            }

            if ($action === 'toggle_status') {
                $task = $this->findTaskOrFail($request, $taskRepository);
                if (!$customerRepository->canWrite($task->getProject()->getCustomer(), $user)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }
                $task->setStatus($task->isOpen() ? Task::STATUS_COMPLETED : Task::STATUS_OPEN);
                $taskRepository->save($task);
                $this->addFlash('success', $translator->trans('tt.tasks.status_updated', array('%label%' => $level3Singular), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
            }

            if ($action === 'assign_member') {
                $task = $this->findTaskOrFail($request, $taskRepository);
                if (!$customerRepository->canWrite($task->getProject()->getCustomer(), $user)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }
                $member = $userRepository->find((int) $request->request->get('member_id', 0));
                if (!$member instanceof User || !$member->isMember() || !$member->isActive()) {
                    $this->addFlash('error', $translator->trans('tt.tasks.invalid_member', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
                }
                if (!$taskRepository->isAssignedToMember($task, $member)) {
                    $task->getAssignments()->add(new TaskAssignment($task, $member, $user));
                    $taskRepository->save($task);
                }
                $this->addFlash('success', $translator->trans('tt.tasks.member_assigned', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
            }

            if ($action === 'remove_assignment') {
                $task = $this->findTaskOrFail($request, $taskRepository);
                if (!$customerRepository->canWrite($task->getProject()->getCustomer(), $user)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }
                $assignmentId = (int) $request->request->get('assignment_id', 0);
                foreach ($task->getAssignments() as $assignment) {
                    if ($assignment->getId() === $assignmentId) {
                        $task->getAssignments()->removeElement($assignment);
                        $entityManager->remove($assignment);
                        break;
                    }
                }
                $entityManager->flush();
                $this->addFlash('success', $translator->trans('tt.tasks.member_removed', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_tasks', array('project' => $filterProjectId));
            }
        }

        $filterProjectId = (int) $request->query->get('project', 0);
        $tasks = $isAdmin
            ? $taskRepository->findAccessibleForAdmin($user, $filterProjectId > 0 ? $filterProjectId : null)
            : $taskRepository->findAssignedToMember($user);

        $taskIds = array_values(array_filter(array_map(static fn (Task $t): ?int => $t->getId(), $tasks)));
        $entriesByTask = $timeEntryRepository->findGroupedByTaskIds($taskIds, $isAdmin ? null : $user);
        $activeMembers = $isAdmin
            ? $userRepository->findBy(array('roleId' => User::ROLE_ID_MEMBER, 'isActive' => true), array('name' => 'ASC'))
            : array();

        $canWriteMap = array();
        $conditionsMap = array();
        $budgetMap = array();
        $entryCounts = array();
        $assignedByMap = array();

        foreach ($tasks as $t) {
            $tid = $t->getId();
            $canWriteMap[$tid] = $isAdmin ? $customerRepository->canWrite($t->getProject()->getCustomer(), $user) : true;
            $cond = $helper->resolveTaskConditions($t);
            $conditionsMap[$tid] = $cond;
            $entryCounts[$tid] = count($entriesByTask[$tid] ?? array());

            if ($isAdmin) {
                $consumption = $timeEntryRepository->getTaskConsumption($t);
                $budgetMap[$tid] = $helper->buildBudgetProgress(
                    $t->getBudgetType(),
                    $t->getBudgetValue(),
                    $consumption['minutes'],
                    $consumption['amount'],
                    $cond['currency']
                );
            } else {
                foreach ($t->getAssignments() as $assign) {
                    if ($assign->getMember()->getId() === $user->getId()) {
                        $assignedByMap[$tid] = $assign->getAssignedBy()->getDisplayName();
                        break;
                    }
                }
            }
        }

        return $this->render('time_tracking/tasks.html.twig', array(
            'tasks' => $tasks,
            'is_admin_view' => $isAdmin,
            'accessible_projects' => $accessibleProjects,
            'writable_projects' => $writableProjects,
            'active_members' => $activeMembers,
            'can_write_map' => $canWriteMap,
            'conditions_map' => $conditionsMap,
            'budget_map' => $budgetMap,
            'entry_counts' => $entryCounts,
            'assigned_by_map' => $assignedByMap,
            'filter_project_id' => $filterProjectId,
            'edit_id' => $isAdmin ? (int) $request->query->get('edit', 0) : 0,
            'today_iso' => (new \DateTimeImmutable())->format('Y-m-d'),
            'active_nav' => 'tt_tasks',
        ));
    }

    private function findTaskOrFail(Request $request, TaskRepository $taskRepository): Task
    {
        $task = $taskRepository->find((int) $request->request->get('task_id', 0));
        if (!$task instanceof Task) {
            throw $this->createNotFoundException('Task not found.');
        }

        return $task;
    }
}
