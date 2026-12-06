<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Syntaxys\Dyddit\StandardEdition\Entity\Task;

class TimeTrackingHelper
{
    public function __construct(
        private readonly TimeTrackingSettingsProvider $settingsProvider,
    ) {
    }

    /**
     * Resolves effective rate, currency, and admin settings along Task -> Project -> Customer -> Admin Basic Settings.
     *
     * @return array{
     *     rate: ?float,
     *     currency: string,
     *     inherited: bool,
     *     date_format: string,
     *     duration_format: string,
     *     rounding_minutes: int,
     *     billable_default: bool
     * }
     */
    public function resolveTaskConditions(Task $task): array
    {
        $project = $task->getProject();
        $customer = $project->getCustomer();
        $ownerSettings = $this->settingsProvider->getForAdmin($customer->getOwner());

        $rate = $task->getHourlyRate()
            ?? $project->getHourlyRate()
            ?? $customer->getHourlyRate()
            ?? $ownerSettings['hourly_rate'];

        $currency = $task->getCurrency()
            ?? $project->getCurrency()
            ?? $customer->getCurrency()
            ?? $ownerSettings['currency'];

        return array(
            'rate' => $rate,
            'currency' => $currency,
            'inherited' => ($task->getHourlyRate() === null && $project->getHourlyRate() === null && $customer->getHourlyRate() === null),
            'date_format' => $ownerSettings['date_format'],
            'duration_format' => $ownerSettings['duration_format'],
            'rounding_minutes' => $ownerSettings['rounding_minutes'],
            'billable_default' => $ownerSettings['billable_default'],
        );
    }

    /**
     * Parses duration inputs like "1.5", "1,5", "1:30", "90m", or "45" (treated as decimal hours if plain number).
     */
    public function parseDurationMinutes(string $rawInput, int $roundingMinutes = 1): ?int
    {
        $clean = mb_strtolower(trim($rawInput));
        if ($clean === '') {
            return null;
        }

        $minutes = null;

        if (preg_match('/^(\d+)\s*:\s*(\d{1,2})$/', $clean, $m)) {
            $hours = (int) $m[1];
            $mins = (int) $m[2];
            if ($mins >= 60) {
                return null;
            }
            $minutes = ($hours * 60) + $mins;
        } elseif (preg_match('/^(\d+)\s*m(?:in)?$/', $clean, $m)) {
            $minutes = (int) $m[1];
        } else {
            $decimalStr = str_replace(array(',', 'h'), array('.', ''), $clean);
            $decimalStr = trim($decimalStr);
            if (!is_numeric($decimalStr)) {
                return null;
            }
            $hours = (float) $decimalStr;
            if ($hours <= 0) {
                return null;
            }
            $minutes = (int) round($hours * 60);
        }

        if ($minutes === null || $minutes <= 0) {
            return null;
        }

        if ($roundingMinutes > 1) {
            $minutes = (int) (ceil(round($minutes / $roundingMinutes, 6)) * $roundingMinutes);
        }

        return $minutes;
    }

    public function formatDuration(int $minutes, string $format = 'decimal'): string
    {
        if ($format === 'hhmm') {
            $h = intdiv($minutes, 60);
            $m = $minutes % 60;
            return sprintf('%02d:%02d h', $h, $m);
        }

        $hours = $minutes / 60;
        return number_format($hours, 2, ',', '.') . ' h';
    }

    /**
     * Builds progress metrics for green -> amber -> red budget bar.
     *
     * @return array{
     *     has_budget: bool,
     *     type: ?string,
     *     target: float,
     *     used: float,
     *     percent: int,
     *     bar_width: int,
     *     state: 'ok'|'warn'|'over',
     *     currency: string
     * }
     */
    public function buildBudgetProgress(?string $budgetType, ?float $budgetValue, int $usedMinutes, float $usedAmount, string $currency): array
    {
        if ($budgetType === null || $budgetValue === null || $budgetValue <= 0) {
            return array(
                'has_budget' => false,
                'type' => null,
                'target' => 0.0,
                'used' => 0.0,
                'percent' => 0,
                'bar_width' => 0,
                'state' => 'ok',
                'currency' => $currency,
            );
        }

        $used = ($budgetType === 'hours') ? round($usedMinutes / 60, 2) : round($usedAmount, 2);
        $percent = (int) round(($used / $budgetValue) * 100);
        $state = 'ok';
        if ($percent > 100) {
            $state = 'over';
        } elseif ($percent >= 80) {
            $state = 'warn';
        }

        return array(
            'has_budget' => true,
            'type' => $budgetType,
            'target' => $budgetValue,
            'used' => $used,
            'percent' => $percent,
            'bar_width' => min(100, max(0, $percent)),
            'state' => $state,
            'currency' => $currency,
        );
    }

    public function normalizeTimeInput(?string $rawTime): ?string
    {
        $trimmed = $rawTime !== null ? trim($rawTime) : '';
        if ($trimmed === '') {
            return null;
        }
        if (preg_match('/^(\d{1,2}):([0-5]\d)$/', $trimmed, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23) {
                return sprintf('%02d:%02d', $h, $min);
            }
        }

        return null;
    }

    /**
     * Resolves duration in minutes either from explicit duration input or from start_time + end_time.
     */
    public function resolveEntryMinutes(string $rawDuration, ?string $startTime, ?string $endTime, int $roundingMinutes = 1): ?int
    {
        $cleanDuration = trim($rawDuration);
        if ($cleanDuration !== '') {
            return $this->parseDurationMinutes($cleanDuration, $roundingMinutes);
        }

        if ($startTime !== null && $endTime !== null) {
            [$sh, $sm] = array_map('intval', explode(':', $startTime));
            [$eh, $em] = array_map('intval', explode(':', $endTime));
            $diff = (($eh * 60) + $em) - (($sh * 60) + $sm);
            if ($diff <= 0) {
                return null;
            }
            if ($roundingMinutes > 1) {
                $diff = (int) (ceil(round($diff / $roundingMinutes, 6)) * $roundingMinutes);
            }
            return $diff;
        }

        return null;
    }

    public function formatTimeRange(?string $startTime, int $durationMinutes): ?string
    {
        if ($startTime === null || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $startTime, $m)) {
            return null;
        }

        $startTotal = ((int) $m[1] * 60) + (int) $m[2];
        $endTotal = ($startTotal + $durationMinutes) % 1440;
        $endStr = sprintf('%02d:%02d', intdiv($endTotal, 60), $endTotal % 60);

        return $startTime . '–' . $endStr;
    }
}
