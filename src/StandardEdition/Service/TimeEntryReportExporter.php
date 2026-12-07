<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\Task;
use Syntaxys\Dyddit\StandardEdition\Entity\TimeEntry;
use Twig\Environment;

class TimeEntryReportExporter
{
    public function __construct(
        private readonly TimeTrackingHelper $helper,
        private readonly TranslatorInterface $translator,
        private readonly RoleLabelProvider $labelProvider,
        private readonly Environment $twig,
    ) {
    }
    /**
     * @param list<TimeEntry> $entries
     * @param array<string, mixed> $conditions
     */
    public function exportSpreadsheet(
        Task $task,
        array $entries,
        array $conditions,
        bool $isAdminView,
        string $format,
        string $locale,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): StreamedResponse {
        $ext = ($format === 'ods') ? 'ods' : 'xlsx';
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($this->translator->trans('tt.report.sheet_title', array(), 'timetracking', $locale), 0, 31));

        $level1Label = $this->labelProvider->getHierarchyLabel('level1_singular', $locale);
        $level2Label = $this->labelProvider->getHierarchyLabel('level2_singular', $locale);
        $level3Label = $this->labelProvider->getHierarchyLabel('level3_singular', $locale);

        $sheet->setCellValue('A1', sprintf(
            '%s: %s · %s: %s',
            $level1Label,
            $task->getProject()->getCustomer()->getName(),
            $level2Label,
            $task->getProject()->getName()
        ));
        $sheet->setCellValue('A2', sprintf('%s: %s', $level3Label, $task->getName()));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);

        if ($dateFrom !== null || $dateTo !== null) {
            $periodLabel = sprintf('%s: %s – %s',
                $this->translator->trans('tt.report.period_label', array(), 'timetracking', $locale),
                $dateFrom ?? '…',
                $dateTo ?? '…'
            );
            $sheet->setCellValue('A3', $periodLabel);
        }

        $headerRow = 5;
        $headers = array(
            $this->translator->trans('tt.entries.date_label', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_time_range', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_hours', array(), 'timetracking', $locale),
            $this->translator->trans('tt.entries.description_label', array(), 'timetracking', $locale),
        );

        if ($isAdminView) {
            $headers[] = $this->translator->trans('tt.report.col_user', array(), 'timetracking', $locale);
            $headers[] = $this->translator->trans('tt.entries.billable_label', array(), 'timetracking', $locale);
            $headers[] = $this->translator->trans('tt.report.col_rate', array(), 'timetracking', $locale);
            $headers[] = $this->translator->trans('tt.report.col_amount', array(), 'timetracking', $locale);
            $headers[] = $this->translator->trans('tt.report.col_status', array(), 'timetracking', $locale);
        } else {
            $headers[] = $this->translator->trans('tt.report.col_status', array(), 'timetracking', $locale);
        }

        foreach ($headers as $idx => $h) {
            $coord = Coordinate::stringFromColumnIndex($idx + 1) . $headerRow;
            $cell = $sheet->getCell($coord);
            $cell->setValue($h);
            $cell->getStyle()->getFont()->setBold(true);
            $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
        }

        $row = $headerRow + 1;
        $totalMinutes = 0;
        $totalAmount = 0.0;

        foreach ($entries as $entry) {
            $mins = $entry->getDurationMinutes();
            $hours = round($mins / 60, 2);
            $totalMinutes += $mins;
            $range = $this->helper->formatTimeRange($entry->getStartTime(), $mins) ?? '';

            $sheet->setCellValue('A' . $row, $entry->getWorkDate()->format($conditions['date_format']));
            $sheet->setCellValue('B' . $row, $range);
            $sheet->setCellValue('C' . $row, $hours);
            $sheet->setCellValue('D' . $row, $entry->getDescription());

            if ($isAdminView) {
                $amount = $entry->getCalculatedAmount();
                $totalAmount += $amount;
                $sheet->setCellValue('E' . $row, $entry->getUser()->getDisplayName());
                $sheet->setCellValue('F' . $row, $this->translator->trans($entry->isBillable() ? 'tt.report.yes' : 'tt.report.no', array(), null, $locale));
                $sheet->setCellValue('G' . $row, $entry->getAppliedHourlyRate() ?? 0.0);
                $sheet->setCellValue('H' . $row, $amount);
                $sheet->setCellValue('I' . $row, $entry->isCustomerBilled() ? $this->translator->trans('tt.entries.billed_badge', array(), 'timetracking', $locale) : '');
            } else {
                $sheet->setCellValue('E' . $row, $entry->isMemberPaid() ? $this->translator->trans('tt.entries.paid_badge', array(), 'timetracking', $locale) : '');
            }
            $row++;
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setCellValue('A' . $row, $this->translator->trans('tt.report.total_label', array(), 'timetracking', $locale));
        $sheet->setCellValue('C' . $row, round($totalMinutes / 60, 2));
        $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->getFont()->setBold(true);
        if ($isAdminView) {
            $sheet->setCellValue('H' . $row, round($totalAmount, 2));
        }

        for ($c = 1; $c <= count($headers); $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $filename = $this->buildFilename($task, $ext);
        $contentType = ($ext === 'ods')
            ? 'application/vnd.oasis.opendocument.spreadsheet'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return new StreamedResponse(static function () use ($spreadsheet, $ext): void {
            $writer = ($ext === 'ods') ? new Ods($spreadsheet) : new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, array(
            'Content-Type' => $contentType,
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'Cache-Control' => 'max-age=0',
        ));
    }

    /**
     * @param list<TimeEntry> $entries
     * @param array<string, mixed> $conditions
     */
    public function exportPdf(
        Task $task,
        array $entries,
        array $conditions,
        bool $isAdminView,
        string $locale,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): Response {
        $rows = array();
        $totalMinutes = 0;
        $totalAmount = 0.0;

        foreach ($entries as $entry) {
            $mins = $entry->getDurationMinutes();
            $totalMinutes += $mins;
            $amount = $entry->getCalculatedAmount();
            if ($isAdminView) {
                $totalAmount += $amount;
            }

            $rows[] = array(
                'date' => $entry->getWorkDate()->format($conditions['date_format']),
                'time_range' => $this->helper->formatTimeRange($entry->getStartTime(), $mins),
                'duration' => $this->helper->formatDuration($mins, $conditions['duration_format']),
                'description' => $entry->getDescription(),
                'user_name' => $entry->getUser()->getDisplayName(),
                'billable' => $entry->isBillable(),
                'rate' => $entry->getAppliedHourlyRate(),
                'amount' => $amount,
                'currency' => $entry->getAppliedCurrency(),
                'status_label' => $isAdminView
                    ? ($entry->isCustomerBilled() ? $this->translator->trans('tt.entries.billed_badge', array(), 'timetracking', $locale) : '')
                    : ($entry->isMemberPaid() ? $this->translator->trans('tt.entries.paid_badge', array(), 'timetracking', $locale) : ''),
            );
        }

        $html = $this->twig->render('time_tracking/report_pdf.html.twig', array(
            'task' => $task,
            'rows' => $rows,
            'total_duration' => $this->helper->formatDuration($totalMinutes, $conditions['duration_format']),
            'total_amount' => round($totalAmount, 2),
            'currency' => $conditions['currency'],
            'is_admin_view' => $isAdminView,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'generated_at' => (new \DateTimeImmutable())->format($conditions['date_format'] . ' H:i'),
        ));

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), 200, array(
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $this->buildFilename($task, 'pdf')),
        ));
    }

    /**
     * @param list<TimeEntry> $entries
     * @param array<string, mixed> $conditions
     */
    public function exportCustomerSpreadsheet(
        \Syntaxys\Dyddit\StandardEdition\Entity\Customer $customer,
        array $entries,
        array $conditions,
        string $format,
        string $locale,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): StreamedResponse {
        $ext = ($format === 'ods') ? 'ods' : 'xlsx';
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($this->translator->trans('tt.report.sheet_title', array(), 'timetracking', $locale), 0, 31));

        $level1Label = $this->labelProvider->getHierarchyLabel('level1_singular', $locale);
        $level2Label = $this->labelProvider->getHierarchyLabel('level2_singular', $locale);
        $level3Label = $this->labelProvider->getHierarchyLabel('level3_singular', $locale);

        $sheet->setCellValue('A1', sprintf('%s: %s', $level1Label, $customer->getName()));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        if ($dateFrom !== null || $dateTo !== null) {
            $sheet->setCellValue('A2', sprintf(
                '%s: %s – %s',
                $this->translator->trans('tt.report.period_label', array(), 'timetracking', $locale),
                $dateFrom ?? '…',
                $dateTo ?? '…'
            ));
        }

        $headerRow = 4;
        $headers = array(
            $this->translator->trans('tt.entries.date_label', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_time_range', array(), 'timetracking', $locale),
            $level2Label,
            $level3Label,
            $this->translator->trans('tt.report.col_hours', array(), 'timetracking', $locale),
            $this->translator->trans('tt.entries.description_label', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_user', array(), 'timetracking', $locale),
            $this->translator->trans('tt.entries.billable_label', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_rate', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_amount', array(), 'timetracking', $locale),
            $this->translator->trans('tt.report.col_status', array(), 'timetracking', $locale),
        );

        foreach ($headers as $idx => $h) {
            $coord = Coordinate::stringFromColumnIndex($idx + 1) . $headerRow;
            $cell = $sheet->getCell($coord);
            $cell->setValue($h);
            $cell->getStyle()->getFont()->setBold(true);
            $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
        }

        $row = $headerRow + 1;
        $totalMinutes = 0;
        $totalAmount = 0.0;

        foreach ($entries as $entry) {
            $mins = $entry->getDurationMinutes();
            $hours = round($mins / 60, 2);
            $totalMinutes += $mins;
            $amount = $entry->getCalculatedAmount();
            $totalAmount += $amount;
            $range = $this->helper->formatTimeRange($entry->getStartTime(), $mins) ?? '';
            $task = $entry->getTask();

            $sheet->setCellValue('A' . $row, $entry->getWorkDate()->format($conditions['date_format']));
            $sheet->setCellValue('B' . $row, $range);
            $sheet->setCellValue('C' . $row, $task->getProject()->getName());
            $sheet->setCellValue('D' . $row, $task->getName());
            $sheet->setCellValue('E' . $row, $hours);
            $sheet->setCellValue('F' . $row, $entry->getDescription());
            $sheet->setCellValue('G' . $row, $entry->getUser()->getDisplayName());
            $sheet->setCellValue('H' . $row, $this->translator->trans($entry->isBillable() ? 'tt.report.yes' : 'tt.report.no', array(), 'timetracking', $locale));
            $sheet->setCellValue('I' . $row, $entry->getAppliedHourlyRate() ?? 0.0);
            $sheet->setCellValue('J' . $row, $amount);
            $sheet->setCellValue('K' . $row, $entry->isCustomerBilled() ? $this->translator->trans('tt.entries.billed_badge', array(), 'timetracking', $locale) : '');
            $row++;
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->setCellValue('A' . $row, $this->translator->trans('tt.report.total_label', array(), 'timetracking', $locale));
        $sheet->setCellValue('E' . $row, round($totalMinutes / 60, 2));
        $sheet->setCellValue('J' . $row, round($totalAmount, 2));
        $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->getFont()->setBold(true);

        for ($c = 1; $c <= count($headers); $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $filename = $this->buildFilenameFromName($customer->getName(), $ext);
        $contentType = ($ext === 'ods')
            ? 'application/vnd.oasis.opendocument.spreadsheet'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return new StreamedResponse(static function () use ($spreadsheet, $ext): void {
            $writer = ($ext === 'ods') ? new Ods($spreadsheet) : new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, array(
            'Content-Type' => $contentType,
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'Cache-Control' => 'max-age=0',
        ));
    }

    /**
     * @param list<TimeEntry> $entries
     * @param array<string, mixed> $conditions
     */
    public function exportCustomerPdf(
        \Syntaxys\Dyddit\StandardEdition\Entity\Customer $customer,
        array $entries,
        array $conditions,
        string $locale,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): Response {
        $rows = array();
        $totalMinutes = 0;
        $totalAmount = 0.0;

        foreach ($entries as $entry) {
            $mins = $entry->getDurationMinutes();
            $totalMinutes += $mins;
            $amount = $entry->getCalculatedAmount();
            $totalAmount += $amount;
            $task = $entry->getTask();

            $rows[] = array(
                'date' => $entry->getWorkDate()->format($conditions['date_format']),
                'time_range' => $this->helper->formatTimeRange($entry->getStartTime(), $mins),
                'project_name' => $task->getProject()->getName(),
                'task_name' => $task->getName(),
                'duration' => $this->helper->formatDuration($mins, $conditions['duration_format']),
                'description' => $entry->getDescription(),
                'user_name' => $entry->getUser()->getDisplayName(),
                'billable' => $entry->isBillable(),
                'rate' => $entry->getAppliedHourlyRate(),
                'amount' => $amount,
                'currency' => $entry->getAppliedCurrency(),
                'status_label' => $entry->isCustomerBilled() ? $this->translator->trans('tt.entries.billed_badge', array(), 'timetracking', $locale) : '',
            );
        }

        $html = $this->twig->render('time_tracking/report_pdf.html.twig', array(
            'customer' => $customer,
            'task' => null,
            'rows' => $rows,
            'total_duration' => $this->helper->formatDuration($totalMinutes, $conditions['duration_format']),
            'total_amount' => round($totalAmount, 2),
            'currency' => $conditions['currency'],
            'is_admin_view' => true,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'generated_at' => (new \DateTimeImmutable())->format($conditions['date_format'] . ' H:i'),
        ));

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return new Response($dompdf->output(), 200, array(
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $this->buildFilenameFromName($customer->getName(), 'pdf')),
        ));
    }

    private function buildFilenameFromName(string $name, string $ext): string
    {
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name) ?: 'report';
        return sprintf('dyddit-%s-%s.%s', trim($slug, '-'), (new \DateTimeImmutable())->format('Y-m-d'), $ext);
    }

    private function buildFilename(Task $task, string $ext): string
    {
        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $task->getName()) ?: 'report';
        return sprintf('dyddit-%s-%s.%s', trim($slug, '-'), (new \DateTimeImmutable())->format('Y-m-d'), $ext);
    }
}
