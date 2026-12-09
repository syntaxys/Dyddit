<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Repository\SystemSettingRepository;

class EmailBackupService
{
    public const KEY_ENABLED = 'backup.auto.enabled';
    public const KEY_INTERVAL = 'backup.auto.interval';
    public const KEY_RECIPIENT = 'backup.auto.recipient';
    public const KEY_LAST_SENT_AT = 'backup.auto.last_sent_at';

    public const INTERVAL_DAILY = 'daily';
    public const INTERVAL_WEEKLY = 'weekly';
    public const INTERVAL_MONTHLY = 'monthly';

    public function __construct(
        private readonly BackupService $backupService,
        private readonly DydditMailer $mailer,
        private readonly SystemSettingRepository $settingRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function isMailerConfigured(): bool
    {
        return $this->mailer->isConfigured();
    }

    /**
     * @return array{enabled: bool, interval: string, recipient: string, lastSentAt: ?\DateTimeImmutable}
     */
    public function getAutoConfig(): array
    {
        $lastRaw = $this->settingRepository->get(self::KEY_LAST_SENT_AT, '');
        $lastSentAt = null;
        if ($lastRaw !== null && $lastRaw !== '') {
            try {
                $lastSentAt = new \DateTimeImmutable($lastRaw);
            } catch (\Throwable) {
                $lastSentAt = null;
            }
        }

        $interval = $this->settingRepository->get(self::KEY_INTERVAL, self::INTERVAL_WEEKLY) ?? self::INTERVAL_WEEKLY;
        if (!in_array($interval, [self::INTERVAL_DAILY, self::INTERVAL_WEEKLY, self::INTERVAL_MONTHLY], true)) {
            $interval = self::INTERVAL_WEEKLY;
        }

        return [
            'enabled' => ($this->settingRepository->get(self::KEY_ENABLED, '0') === '1'),
            'interval' => $interval,
            'recipient' => trim((string) $this->settingRepository->get(self::KEY_RECIPIENT, '')),
            'lastSentAt' => $lastSentAt,
        ];
    }

    public function saveAutoConfig(bool $enabled, string $interval, string $recipient): void
    {
        if (!in_array($interval, [self::INTERVAL_DAILY, self::INTERVAL_WEEKLY, self::INTERVAL_MONTHLY], true)) {
            $interval = self::INTERVAL_WEEKLY;
        }

        $this->settingRepository->set(self::KEY_ENABLED, $enabled ? '1' : '0');
        $this->settingRepository->set(self::KEY_INTERVAL, $interval);
        $this->settingRepository->set(self::KEY_RECIPIENT, mb_strtolower(trim($recipient)));
    }

    public function isDue(): bool
    {
        if (!$this->mailer->isConfigured()) {
            return false;
        }

        $config = $this->getAutoConfig();
        if (!$config['enabled'] || $config['recipient'] === '' || !filter_var($config['recipient'], FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if ($config['lastSentAt'] === null) {
            return true;
        }

        $threshold = match ($config['interval']) {
            self::INTERVAL_DAILY => new \DateTimeImmutable('-24 hours'),
            self::INTERVAL_MONTHLY => new \DateTimeImmutable('-30 days'),
            default => new \DateTimeImmutable('-7 days'),
        };

        return $config['lastSentAt'] <= $threshold;
    }

    public function sendBackupTo(string $recipientEmail, string $locale = 'de', bool $isAutomatic = false): void
    {
        if (!$this->mailer->isConfigured()) {
            throw new \RuntimeException('SMTP mailer is not configured.');
        }

        $backup = $this->backupService->createDatabaseZipBackup('Dyddit');
        $zipPath = $backup['zipPath'];
        $downloadName = $backup['downloadName'];

        try {
            $sizeKb = is_file($zipPath) ? number_format(filesize($zipPath) / 1024, 1, ',', '.') : '0,0';
            $nowFormatted = (new \DateTimeImmutable())->format('d.m.Y H:i');

            $subjectKey = $isAutomatic ? 'backup.email.auto_subject' : 'backup.email.manual_subject';
            $bodyKey = $isAutomatic ? 'backup.email.auto_body' : 'backup.email.manual_body';

            $email = $this->mailer->createEmail()
                ->to($recipientEmail)
                ->subject($this->translator->trans($subjectKey, ['%date%' => $nowFormatted], 'backup', $locale))
                ->text($this->translator->trans($bodyKey, [
                    '%date%' => $nowFormatted,
                    '%filename%' => $downloadName,
                    '%size%' => $sizeKb . ' KB',
                ], 'backup', $locale))
                ->attachFromPath($zipPath, $downloadName, 'application/zip');

            $this->mailer->send($email);

            if ($isAutomatic) {
                $this->settingRepository->set(self::KEY_LAST_SENT_AT, (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM));
            }
        } finally {
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }

    public function runScheduledIfDue(): void
    {
        if (!$this->isDue()) {
            return;
        }

        $config = $this->getAutoConfig();
        // Set timestamp right before sending to prevent duplicate parallel sends
        $this->settingRepository->set(self::KEY_LAST_SENT_AT, (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM));

        try {
            $this->sendBackupTo($config['recipient'], 'de', true);
        } catch (\Throwable) {
            // Do not break user requests if SMTP temporarily fails
        }
    }
}
