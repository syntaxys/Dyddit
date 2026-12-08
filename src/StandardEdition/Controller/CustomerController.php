<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\Customer;
use Syntaxys\Dyddit\StandardEdition\Entity\CustomerShare;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingSettingsProvider;

#[Route('/time-tracking/customers')]
#[IsGranted('ROLE_ADMIN')]
class CustomerController extends AbstractController
{
    #[Route('', name: 'app_tt_customers', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        CustomerRepository $customerRepository,
        UserRepository $userRepository,
        RoleLabelProvider $labelProvider,
        TimeTrackingSettingsProvider $settingsProvider,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
    ): Response {
        /** @var User $admin */
        $admin = $this->getUser();
        $locale = $admin->getPreferredLocale();
        $level1Singular = $labelProvider->getHierarchyLabel('level1_singular');

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('tt_customers', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', '');

            if ($action === 'create') {
                $name = trim((string) $request->request->get('name', ''));
                if ($name === '') {
                    $this->addFlash('error', $translator->trans('tt.customers.name_required', ['%label%' => $level1Singular], 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_customers');
                }

                $rate = $this->parseOptionalRate((string) $request->request->get('hourly_rate', ''), $translator, $locale);
                if ($rate === false) {
                    return $this->redirectToRoute('app_tt_customers');
                }

                $customer = new Customer($admin);
                $customer->setName($name);
                $customer->setCustomerNumber((string) $request->request->get('customer_number', ''));
                $customer->setHourlyRate($rate);
                $customer->setCurrency((string) $request->request->get('currency', ''));

                $customerRepository->save($customer);
                $this->addFlash('success', $translator->trans('tt.customers.created', ['%label%' => $level1Singular], 'timetracking', $locale));

                return $this->redirectToRoute('app_tt_customers');
            }

            if ($action === 'update') {
                $customer = $this->findCustomerOrFail($request, $customerRepository);
                if (!$customerRepository->canWrite($customer, $admin)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }

                $name = trim((string) $request->request->get('name', ''));
                if ($name === '') {
                    $this->addFlash('error', $translator->trans('tt.customers.name_required', ['%label%' => $level1Singular], 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_customers');
                }

                $rate = $this->parseOptionalRate((string) $request->request->get('hourly_rate', ''), $translator, $locale);
                if ($rate === false) {
                    return $this->redirectToRoute('app_tt_customers');
                }

                $customer->setName($name);
                $customer->setCustomerNumber((string) $request->request->get('customer_number', ''));
                $customer->setHourlyRate($rate);
                $customer->setCurrency((string) $request->request->get('currency', ''));

                $customerRepository->save($customer);
                $this->addFlash('success', $translator->trans('tt.customers.updated', ['%label%' => $level1Singular], 'timetracking', $locale));

                return $this->redirectToRoute('app_tt_customers');
            }

            if ($action === 'toggle_archive') {
                $customer = $this->findCustomerOrFail($request, $customerRepository);
                if (!$customerRepository->canWrite($customer, $admin)) {
                    throw $this->createAccessDeniedException('Write access denied.');
                }

                $customer->setIsArchived(!$customer->isArchived());
                $customerRepository->save($customer);
                $this->addFlash('success', $translator->trans(
                    $customer->isArchived() ? 'tt.customers.archived' : 'tt.customers.unarchived',
                    ['%label%' => $level1Singular],
                    'timetracking',
                    $locale
                ));

                return $this->redirectToRoute('app_tt_customers');
            }

            if ($action === 'add_share') {
                $customer = $this->findCustomerOrFail($request, $customerRepository);
                if ($customer->getOwner()->getId() !== $admin->getId()) {
                    throw $this->createAccessDeniedException('Only the owner can manage shares.');
                }

                $targetAdminId = (int) $request->request->get('shared_with_id', 0);
                $permission = (string) $request->request->get('permission', CustomerShare::PERMISSION_READ);
                $targetAdmin = $userRepository->find($targetAdminId);

                if (!$targetAdmin instanceof User || !$targetAdmin->isAdmin() || !$targetAdmin->isActive() || $targetAdmin->getId() === $admin->getId()) {
                    $this->addFlash('error', $translator->trans('tt.customers.invalid_share_target', [], 'timetracking', $locale));
                    return $this->redirectToRoute('app_tt_customers');
                }

                if (!in_array($permission, [CustomerShare::PERMISSION_READ, CustomerShare::PERMISSION_WRITE], true)) {
                    $permission = CustomerShare::PERMISSION_READ;
                }

                $existingShare = null;
                foreach ($customer->getShares() as $share) {
                    if ($share->getSharedWith()->getId() === $targetAdmin->getId()) {
                        $existingShare = $share;
                        break;
                    }
                }

                if ($existingShare instanceof CustomerShare) {
                    $existingShare->setPermission($permission);
                } else {
                    $customer->getShares()->add(new CustomerShare($customer, $targetAdmin, $permission));
                }

                $customerRepository->save($customer);
                $this->addFlash('success', $translator->trans('tt.customers.share_saved', [], 'timetracking', $locale));

                return $this->redirectToRoute('app_tt_customers');
            }

            if ($action === 'remove_share') {
                $customer = $this->findCustomerOrFail($request, $customerRepository);
                if ($customer->getOwner()->getId() !== $admin->getId()) {
                    throw $this->createAccessDeniedException('Only the owner can manage shares.');
                }

                $shareId = (int) $request->request->get('share_id', 0);
                foreach ($customer->getShares() as $share) {
                    if ($share->getId() === $shareId) {
                        $customer->getShares()->removeElement($share);
                        $entityManager->remove($share);
                        break;
                    }
                }

                $entityManager->flush();
                $this->addFlash('success', $translator->trans('tt.customers.share_removed', [], 'timetracking', $locale));

                return $this->redirectToRoute('app_tt_customers');
            }
        }

        $customers = $customerRepository->findAccessibleForAdmin($admin, true);
        $baseSettings = $settingsProvider->getForAdmin($admin);

        $otherAdmins = array_values(array_filter(
            $userRepository->findBy(['roleId' => User::ROLE_ID_ADMIN, 'isActive' => true], ['name' => 'ASC']),
            static fn (User $u): bool => $u->getId() !== $admin->getId()
        ));

        $accessMap = [];
        $effectiveRates = [];
        foreach ($customers as $c) {
            $accessMap[$c->getId()] = $customerRepository->getAccessLevel($c, $admin);
            $ownerSettings = ($c->getOwner()->getId() === $admin->getId())
                ? $baseSettings
                : $settingsProvider->getForAdmin($c->getOwner());

            $effectiveRates[$c->getId()] = [
                'rate' => $c->getHourlyRate() ?? $ownerSettings['hourly_rate'],
                'currency' => $c->getCurrency() ?? $ownerSettings['currency'],
                'inherited' => ($c->getHourlyRate() === null && $c->getCurrency() === null),
            ];
        }

        $editId = (int) $request->query->get('edit', 0);

        return $this->render('time_tracking/customers.html.twig', [
            'customers' => $customers,
            'access_map' => $accessMap,
            'effective_rates' => $effectiveRates,
            'base_settings' => $baseSettings,
            'other_admins' => $otherAdmins,
            'edit_id' => $editId,
            'active_nav' => 'tt_customers',
        ]);
    }

	private function findCustomerOrFail(Request $request, CustomerRepository $customerRepository): Customer {
		$id = (int) $request->request->get('customer_id', 0);
		$customer = $customerRepository->find($id);
		if (!$customer instanceof Customer) {
			throw $this->createNotFoundException('Record not found.');
		}
		return $customer;
	}
	private function parseOptionalRate(string $rawInput, TranslatorInterface $translator, string $locale): float|false|null {
		$normalized = str_replace(',', '.', trim($rawInput));
		if ($normalized === '') {
			return null;
		}
		if (!is_numeric($normalized) || (float) $normalized < 0) {
			$this->addFlash('error', $translator->trans('tt.settings.invalid_rate', [], 'timetracking', $locale));
			return false;
		}
		return round((float) $normalized, 2);
	}
}
