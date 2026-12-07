<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Service\BackupService;
use Syntaxys\Dyddit\StandardEdition\Service\EmailBackupService;

#[Route('/admin/backup')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class BackupController extends AbstractController
{
    #[Route('', name: 'app_admin_backup', methods: ['GET'])]
    public function index(
        BackupService $backupService,
        EmailBackupService $emailBackupService,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('admin/backup.html.twig', [
            'db_size_bytes' => $backupService->getDatabaseSizeBytes(),
            'mailer_configured' => $emailBackupService->isMailerConfigured(),
            'auto_config' => $emailBackupService->getAutoConfig(),
            'default_recipient' => $user->getEmail(),
            'active_nav' => 'admin_backup',
        ]);
    }

    #[Route('/download', name: 'app_admin_backup_download', methods: ['POST'])]
    public function download(Request $request, BackupService $backupService): Response
    {
        if (!$this->isCsrfTokenValid('admin_backup_download', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $backup = $backupService->createDatabaseZipBackup('Dyddit');

        $response = new BinaryFileResponse($backup['zipPath']);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $backup['downloadName']
        );
        $response->deleteFileAfterSend(true);

        return $response;
    }

    #[Route('/send-email', name: 'app_admin_backup_send_email', methods: ['POST'])]
    public function sendEmail(
        Request $request,
        EmailBackupService $emailBackupService,
        TranslatorInterface $translator,
    ): Response {
        if (!$this->isCsrfTokenValid('admin_backup_send_email', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $locale = $user->getPreferredLocale();

        if (!$emailBackupService->isMailerConfigured()) {
            $this->addFlash('error', $translator->trans('backup.email.smtp_required', [], 'settings', $locale));

            return $this->redirectToRoute('app_admin_backup');
        }

        try {
            $emailBackupService->sendBackupTo($user->getEmail(), $locale, false);
            $this->addFlash('success', $translator->trans('backup.email.sent_success', ['%email%' => $user->getEmail()], 'settings', $locale));
        } catch (\Throwable $e) {
            $this->addFlash('error', $translator->trans('backup.email.sent_error', ['%error%' => $e->getMessage()], 'settings', $locale));
        }

        return $this->redirectToRoute('app_admin_backup');
    }

    #[Route('/auto-settings', name: 'app_admin_backup_auto_settings', methods: ['POST'])]
    public function saveAutoSettings(
        Request $request,
        EmailBackupService $emailBackupService,
        TranslatorInterface $translator,
    ): Response {
        if (!$this->isCsrfTokenValid('admin_backup_auto_settings', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $locale = $user->getPreferredLocale();

        $enabled = $request->request->getBoolean('auto_enabled', false);
        $interval = (string) $request->request->get('auto_interval', EmailBackupService::INTERVAL_WEEKLY);
        $recipient = trim((string) $request->request->get('auto_recipient', ''));

        if ($enabled && ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL))) {
            $this->addFlash('error', $translator->trans('admin.users.invalid_email', [], 'admin', $locale));

            return $this->redirectToRoute('app_admin_backup');
        }

        $emailBackupService->saveAutoConfig($enabled, $interval, $recipient !== '' ? $recipient : $user->getEmail());
        $this->addFlash('success', $translator->trans('backup.auto.saved', [], 'settings', $locale));

        return $this->redirectToRoute('app_admin_backup');
    }
}
