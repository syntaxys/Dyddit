<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\Customer;
use Syntaxys\Dyddit\StandardEdition\Entity\Project;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\ProjectRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TaskRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingHelper;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingSettingsProvider;

#[Route('/time-tracking/projects')]
#[IsGranted('ROLE_ADMIN')]
class ProjectController extends AbstractController
{
    #[Route('', name: 'app_tt_projects', methods: array('GET', 'POST'))]
    public function index(
        Request $request,
        ProjectRepository $projectRepository,
        CustomerRepository $customerRepository,
        TaskRepository $taskRepository,
        TimeEntryRepository $timeEntryRepository,
        TimeTrackingSettingsProvider $settingsProvider,
        TimeTrackingHelper $helper,
        RoleLabelProvider $labelProvider,
        TranslatorInterface $translator,
    ): Response {
        /** @var User $admin */
        $admin = $this->getUser();
        $locale = $admin->getPreferredLocale();
        $level1Singular = $labelProvider->getHierarchyLabel('level1_singular');
        $level2Singular = $labelProvider->getHierarchyLabel('level2_singular');
        $level3Singular = $labelProvider->getHierarchyLabel('level3_singular');

        $accessibleCustomers = $customerRepository->findAccessibleForAdmin($admin, true);
        $writableCustomers = array_values(array_filter(
            $accessibleCustomers,
            static fn (Customer $c): bool => !$c->isArchived() && $customerRepository->canWrite($c, $admin)
        ));

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('tt_projects', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', '');
            $filterCustomerId = (int) $request->query->get('customer', 0);

            if ($action === 'add_entry') {
                $task = $taskRepository->find((int) $request->request->get('task_id', 0));
                if (!$task instanceof Task || !$customerRepository->canWrite($task->getProject()->getCustomer(), $admin)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }
                if (!$task->isOpen()) {
                    $this->addFlash('error', $translator->trans('tt.entries.task_closed', array('%label%' => $level3Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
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
                    return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
                }
                if (!$workDate instanceof \DateTimeImmutable || $description === '') {
                    $this->addFlash('error', $translator->trans('tt.entries.missing_fields', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
                }

                $entry = new TimeEntry($task, $admin, $workDate, $minutes, $description);
                $entry->setStartTime($startTime);
                $entry->setBillable($request->request->has('billable'));
                $entry->setAppliedHourlyRate($conditions['rate']);
                $entry->setAppliedCurrency($conditions['currency']);

                $timeEntryRepository->save($entry);
                $this->addFlash('success', $translator->trans('tt.entries.created', array(), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
            }
            if ($action === 'create' || $action === 'update') {
                $isUpdate = ($action === 'update');
                $project = $isUpdate ? $this->findProjectOrFail($request, $projectRepository) : null;
                if ($project instanceof Project && !$customerRepository->canWrite($project->getCustomer(), $admin)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }

                $customer = $customerRepository->find((int) $request->request->get('customer_id', 0));
                if (!$customer instanceof Customer || !$customerRepository->canWrite($customer, $admin)) {
                    $this->addFlash('error', $translator->trans('tt.projects.invalid_customer', array('%label%' => $level1Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
                }

                $name = trim((string) $request->request->get('name', ''));
                if ($name === '') {
                    $this->addFlash('error', $translator->trans('tt.projects.name_required', array('%label%' => $level2Singular), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
                }

                $rate = $this->parseOptionalDecimal((string) $request->request->get('hourly_rate', ''));
                $budgetValue = $this->parseOptionalDecimal((string) $request->request->get('budget_value', ''));
                if ($rate === false || $budgetValue === false) {
                    $this->addFlash('error', $translator->trans('tt.settings.invalid_rate', array(), 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
                }

                $project = $project ?? new Project($customer);
                $project->setCustomer($customer);
                $project->setProjectNumber((string) $request->request->get('project_number', ''));
                $project->setName($name);
                $project->setDescription((string) $request->request->get('description', ''));
                if ($isUpdate) {
                    $project->setStatus((string) $request->request->get('status', Project::STATUS_ACTIVE));
                }
                $budgetType = (string) $request->request->get('budget_type', '');
                $project->setBudgetType($budgetType !== '' ? $budgetType : null);
                $project->setBudgetValue($budgetValue);
                $project->setHourlyRate($rate);
                $project->setCurrency((string) $request->request->get('currency', ''));

                $projectRepository->save($project);
                $this->addFlash('success', $translator->trans($isUpdate ? 'tt.projects.updated' : 'tt.projects.created', array('%label%' => $level2Singular), 'timetracking', $locale));
                return $this->redirectToRoute('app_tt_projects', array('customer' => $filterCustomerId));
            }
        }

        $filterCustomerId = (int) $request->query->get('customer', 0);
        $projects = $projectRepository->findAccessibleForAdmin($admin, $filterCustomerId > 0 ? $filterCustomerId : null);
        $allTasks = $taskRepository->findAccessibleForAdmin($admin);

        $openTasksByProject = array();
        $openTasks = array();
        $taskRoundingMap = array();
        foreach ($allTasks as $t) {
            if ($t->isOpen() && $customerRepository->canWrite($t->getProject()->getCustomer(), $admin)) {
                $pid = $t->getProject()->getId();
                $openTasksByProject[$pid] = ($openTasksByProject[$pid] ?? 0) + 1;
                $openTasks[] = $t;
                $taskRoundingMap[$t->getId()] = $helper->resolveTaskConditions($t)['rounding_minutes'];
            }
        }

        $baseSettings = $settingsProvider->getForAdmin($admin);
        $canWriteMap = array();
        $effectiveRates = array();
        $budgetMap = array();

        foreach ($projects as $p) {
            $pid = $p->getId();
            $cust = $p->getCustomer();
            $canWriteMap[$pid] = $customerRepository->canWrite($cust, $admin);
            $ownerSettings = ($cust->getOwner()->getId() === $admin->getId())
                ? $baseSettings
                : $settingsProvider->getForAdmin($cust->getOwner());

            $effRate = $p->getHourlyRate() ?? $cust->getHourlyRate() ?? $ownerSettings['hourly_rate'];
            $effCurrency = $p->getCurrency() ?? $cust->getCurrency() ?? $ownerSettings['currency'];

            $effectiveRates[$pid] = array(
                'rate' => $effRate,
                'currency' => $effCurrency,
                'inherited' => ($p->getHourlyRate() === null && $p->getCurrency() === null),
            );

            $consumption = $timeEntryRepository->getProjectConsumption($p);
            $budgetMap[$pid] = $helper->buildBudgetProgress(
                $p->getBudgetType(),
                $p->getBudgetValue(),
                $consumption['minutes'],
                $consumption['amount'],
                $effCurrency
            );
        }

        return $this->render('time_tracking/projects.html.twig', array(
            'projects' => $projects,
            'accessible_customers' => $accessibleCustomers,
            'writable_customers' => $writableCustomers,
            'open_tasks' => $openTasks,
            'open_tasks_by_project' => $openTasksByProject,
            'total_tasks_by_project' => $totalTasksByProject,
            'task_rounding_map' => $taskRoundingMap,
            'can_write_map' => $canWriteMap,
            'effective_rates' => $effectiveRates,
            'budget_map' => $budgetMap,
            'filter_customer_id' => $filterCustomerId,
            'edit_id' => (int) $request->query->get('edit', 0),
            'today_iso' => (new \DateTimeImmutable())->format('Y-m-d'),
            'active_nav' => 'tt_projects',
        ));
    }

    private function findProjectOrFail(Request $request, ProjectRepository $projectRepository): Project
    {
        $project = $projectRepository->find((int) $request->request->get('project_id', 0));
        if (!$project instanceof Project) {
            throw $this->createNotFoundException('Project not found.');
        }

        return $project;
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
}
