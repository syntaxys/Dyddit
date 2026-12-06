<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\SystemSettingRepository;

class TimeTrackingSettingsProvider
{
    public const DEFAULTS = [
        'hourly_rate' => '',
        'currency' => 'EUR',
        'date_format' => 'd.m.Y',
        'duration_format' => 'decimal',
        'rounding_minutes' => '1',
        'billable_default' => '1',
    ];

    public const ALLOWED_DATE_FORMATS = ['d.m.Y', 'Y-m-d', 'm/d/Y'];
    public const ALLOWED_DURATION_FORMATS = ['decimal', 'hhmm'];
    public const ALLOWED_ROUNDING = array(1, 5, 10, 15, 30);

    public function __construct(
        private readonly SystemSettingRepository $settingRepository,
    ) {
    }

    /**
     * @return array{
     *     hourly_rate: ?float,
     *     hourly_rate_raw: string,
     *     currency: string,
     *     date_format: string,
     *     duration_format: string,
     *     rounding_minutes: int,
     *     billable_default: bool
     * }
     */
    public function getForAdmin(User $admin): array
    {
        $prefix = $this->prefix($admin);

        $rawRate = trim((string) $this->settingRepository->get($prefix . 'hourly_rate', self::DEFAULTS['hourly_rate']));
        $hourlyRate = ($rawRate !== '' && is_numeric($rawRate)) ? round((float) $rawRate, 2) : null;

        $currency = strtoupper(trim((string) $this->settingRepository->get($prefix . 'currency', self::DEFAULTS['currency'])));
        if ($currency === '') {
            $currency = 'EUR';
        }

        $dateFormat = (string) $this->settingRepository->get($prefix . 'date_format', self::DEFAULTS['date_format']);
        if (!in_array($dateFormat, self::ALLOWED_DATE_FORMATS, true)) {
            $dateFormat = 'd.m.Y';
        }

        $durationFormat = (string) $this->settingRepository->get($prefix . 'duration_format', self::DEFAULTS['duration_format']);
        if (!in_array($durationFormat, self::ALLOWED_DURATION_FORMATS, true)) {
            $durationFormat = 'decimal';
        }

        $rounding = (int) $this->settingRepository->get($prefix . 'rounding_minutes', self::DEFAULTS['rounding_minutes']);
        if (!in_array($rounding, self::ALLOWED_ROUNDING, true)) {
            $rounding = 1;
        }

        $billable = ($this->settingRepository->get($prefix . 'billable_default', self::DEFAULTS['billable_default']) === '1');

        return [
            'hourly_rate' => $hourlyRate,
            'hourly_rate_raw' => $hourlyRate !== null ? number_format($hourlyRate, 2, '.', '') : '',
            'currency' => $currency,
            'date_format' => $dateFormat,
            'duration_format' => $durationFormat,
            'rounding_minutes' => $rounding,
            'billable_default' => $billable,
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function saveForAdmin(User $admin, array $input): void
    {
        $prefix = $this->prefix($admin);

        $rawRate = str_replace(',', '.', trim((string) ($input['hourly_rate'] ?? '')));
        $cleanRate = ($rawRate !== '' && is_numeric($rawRate) && (float) $rawRate >= 0)
            ? number_format(round((float) $rawRate, 2), 2, '.', '')
            : '';

        $currency = strtoupper(mb_substr(preg_replace('/[^A-Za-z]/', '', (string) ($input['currency'] ?? 'EUR')) ?: 'EUR', 0, 5));

        $dateFormat = (string) ($input['date_format'] ?? 'd.m.Y');
        if (!in_array($dateFormat, self::ALLOWED_DATE_FORMATS, true)) {
            $dateFormat = 'd.m.Y';
        }

        $durationFormat = (string) ($input['duration_format'] ?? 'decimal');
        if (!in_array($durationFormat, self::ALLOWED_DURATION_FORMATS, true)) {
            $durationFormat = 'decimal';
        }

        $rounding = (int) ($input['rounding_minutes'] ?? 1);
        if (!in_array($rounding, self::ALLOWED_ROUNDING, true)) {
            $rounding = 1;
        }

        $billable = !empty($input['billable_default']) ? '1' : '0';

        $this->settingRepository->set($prefix . 'hourly_rate', $cleanRate);
        $this->settingRepository->set($prefix . 'currency', $currency);
        $this->settingRepository->set($prefix . 'date_format', $dateFormat);
        $this->settingRepository->set($prefix . 'duration_format', $durationFormat);
        $this->settingRepository->set($prefix . 'rounding_minutes', (string) $rounding);
        $this->settingRepository->set($prefix . 'billable_default', $billable);
    }

    private function prefix(User $admin): string
    {
        return sprintf('tt.admin.%s.', $admin->getUuid());
    }
}
