<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\SystemSettingRepository;
use Syntaxys\Dyddit\StandardEdition\Service\SecretCipher;
use Syntaxys\Dyddit\StandardEdition\Service\DydditMailer;

#[Route('/admin/email')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class EmailSettingsController extends AbstractController
{
    #[Route('', name: 'app_admin_email', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        SystemSettingRepository $settings,
        SecretCipher $cipher,
        DydditMailer $mailer,
        TranslatorInterface $translator,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('_action', 'save');

            if ($action === 'save') {
                if (!$this->isCsrfTokenValid('admin_email_save', (string) $request->request->get('_token'))) {
                    throw $this->createAccessDeniedException('Invalid CSRF token.');
                }

                $host = trim((string) $request->request->get('smtp_host'));
                $port = max(1, min(65535, (int) $request->request->get('smtp_port', 587)));
                $encryption = (string) $request->request->get('smtp_encryption', 'tls');
                if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
                    $encryption = 'tls';
                }
                $username = trim((string) $request->request->get('smtp_username'));
                $password = (string) $request->request->get('smtp_password');
                $fromEmail = trim((string) $request->request->get('smtp_from_email'));
                $fromName = trim((string) $request->request->get('smtp_from_name'));
                $signatureText = (string) $request->request->get('smtp_signature_text');
                $signatureHtml = (string) $request->request->get('smtp_signature_html');

                $settings->set('smtp.host', $host);
                $settings->set('smtp.port', (string) $port);
                $settings->set('smtp.encryption', $encryption);
                $settings->set('smtp.username', $username);
                $settings->set('smtp.from_email', $fromEmail);
                $settings->set('smtp.from_name', $fromName);
                $settings->set('smtp.signature_text', $signatureText);
                $settings->set('smtp.signature_html', $signatureHtml);

                if ($password !== '') {
                    $settings->set('smtp.password', $cipher->encrypt($password));
                }

                $this->addFlash('success', $translator->trans('admin.email.saved', [], 'admin'));

                return $this->redirectToRoute('app_admin_email');
            }

            if ($action === 'test') {
                if (!$this->isCsrfTokenValid('admin_email_test', (string) $request->request->get('_token'))) {
                    throw $this->createAccessDeniedException('Invalid CSRF token.');
                }

                $recipient = trim((string) $request->request->get('test_recipient'));
                if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                    $this->addFlash('error', $translator->trans('admin.email.test_invalid_recipient', [], 'admin'));

                    return $this->redirectToRoute('app_admin_email');
                }

                try {
                    $bodyText = $translator->trans('admin.email.test_body', [
                        '%host%' => (string) $settings->get('smtp.host', ''),
                    ], 'admin');

                    $email = $mailer->createEmail()
                        ->to($recipient)
                        ->subject($translator->trans('admin.email.test_subject', [], 'admin'))
                        ->text($bodyText);

                    if (trim((string) $settings->get('smtp.signature_html', '')) !== '') {
                        $email->html('<p>' . nl2br(htmlspecialchars($bodyText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>');
                    }

                    $mailer->send($email);
                    $this->addFlash('success', $translator->trans('admin.email.test_sent', ['%recipient%' => $recipient], 'admin'));
                } catch (\Throwable $e) {
                    $this->addFlash('error', $translator->trans('admin.email.test_failed', ['%error%' => $e->getMessage()], 'admin'));
                }

                return $this->redirectToRoute('app_admin_email');
            }
        }

        $smtp = $settings->getMany([
            'smtp.host',
            'smtp.port',
            'smtp.encryption',
            'smtp.username',
            'smtp.from_email',
            'smtp.from_name',
            'smtp.signature_text',
            'smtp.signature_html',
        ]);

        if ($smtp['smtp.port'] === '') {
            $smtp['smtp.port'] = '587';
        }
        if ($smtp['smtp.encryption'] === '') {
            $smtp['smtp.encryption'] = 'tls';
        }
        if ($smtp['smtp.from_name'] === '') {
            $smtp['smtp.from_name'] = 'Dyddit';
        }

        return $this->render('admin/email.html.twig', [
            'smtp' => $smtp,
            'has_password' => ($settings->get('smtp.password', '') ?? '') !== '',
            'is_configured' => $mailer->isConfigured(),
            'default_test_recipient' => $user->getEmail(),
            'active_nav' => 'admin_email',
        ]);
    }
}
