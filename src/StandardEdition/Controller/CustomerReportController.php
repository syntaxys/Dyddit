<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use SortDirection;
use Syntaxys\Dyddit\StandardEdition\Entity\Customer;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\CustomerRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;
use Syntaxys\Dyddit\StandardEdition\Service\TimeEntryReportExporter;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingSettingsProvider;

#[Route('/time-tracking/customers/{id}/report')]
#[IsGranted('ROLE_ADMIN')]
class CustomerReportController extends AbstractController
{
    #[Route('', name: 'app_tt_customer_report', requirements: array('id' => '\d+'), methods: array('GET'))]
    public function download(
        int $id,
        Request $request,
        CustomerRepository $customerRepository,
        TimeEntryRepository $timeEntryRepository,
        TimeTrackingSettingsProvider $settingsProvider,
        TimeEntryReportExporter $exporter,
    ): Response {
        /** @var User $admin */
        $admin = $this->getUser();
        $customer = $customerRepository->find($id);
        if (!$customer instanceof Customer) {
            throw $this->createNotFoundException('Customer not found.');
        }

        if ($customerRepository->getAccessLevel($customer, $admin) === null) {
            throw $this->createAccessDeniedException('Access denied.');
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
            ->innerJoin('e.task', 't')
            ->innerJoin('t.project', 'p')
            ->where('p.customer = :customer')
            ->setParameter('customer', $customer)
            ->orderBy('e.workDate', SortDirection::Ascending)
            ->addOrderBy('e.startTime', SortDirection::Ascending)
            ->addOrderBy('e.id', SortDirection::Ascending);

        if ($fromDate instanceof \DateTimeImmutable) {
            $qb->andWhere('e.workDate >= :fromDate')->setParameter('fromDate', $fromDate);
        }
        if ($toDate instanceof \DateTimeImmutable) {
            $qb->andWhere('e.workDate <= :toDate')->setParameter('toDate', $toDate);
        }
        if ($onlyOpen) {
            $qb->andWhere('e.customerBilledAt IS NULL');
        }

        /** @var list<TimeEntry> $entries */
        $entries = $qb->getQuery()->getResult();
        $ownerSettings = $settingsProvider->getForAdmin($customer->getOwner());
        $conditions = array(
            'currency' => $customer->getCurrency() ?? $ownerSettings['currency'],
            'date_format' => $ownerSettings['date_format'],
            'duration_format' => $ownerSettings['duration_format'],
        );

        $locale = $admin->getPreferredLocale();
        $formattedFrom = ($fromDate instanceof \DateTimeImmutable) ? $fromDate->format($conditions['date_format']) : null;
        $formattedTo = ($toDate instanceof \DateTimeImmutable) ? $toDate->format($conditions['date_format']) : null;

        if ($format === 'pdf') {
            return $exporter->exportCustomerPdf($customer, $entries, $conditions, $locale, $formattedFrom, $formattedTo);
        }

        return $exporter->exportCustomerSpreadsheet($customer, $entries, $conditions, $format, $locale, $formattedFrom, $formattedTo);
    }
}
