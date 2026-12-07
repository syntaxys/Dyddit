<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;
use Syntaxys\Dyddit\StandardEdition\Service\LocaleProvider;
use Syntaxys\Dyddit\StandardEdition\Service\DydditMailer;

#[Route('/settings')]
class SettingsController extends AbstractController
{
    #[Route('/general', name: 'app_settings_general', methods: ['GET', 'POST'])]
    public function general(
        Request $request,
        UserRepository $userRepository,
        TranslatorInterface $translator,
        LocaleProvider $localeProvider,
        DydditMailer $mailer,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $availableLocales = $localeProvider->getAvailableLocales();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('settings_general', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', 'save');

            if ($action === 'resend_verification') {
                $targetEmail = $user->getPendingEmail() ?? $user->getPendingBackupEmail()
                    ?? (!$user->isEmailVerified() ? $user->getEmail() : (!$user->isBackupEmailVerified() ? $user->getBackupEmail() : null));

                if ($targetEmail !== null && $mailer->isConfigured()) {
                    $this->sendVerificationEmail($user, $targetEmail, $userRepository, $mailer, $translator);
                    $this->addFlash('success', $translator->trans('settings.general.verification_sent', ['%email%' => $targetEmail], 'settings'));
                }

                return $this->redirectToRoute('app_settings_general');
            }

            $user->setTitle((string) $request->request->get('title'));
            $user->setFirstName((string) $request->request->get('first_name'));
            $user->setLastName((string) $request->request->get('last_name'));
            $user->setSalutation((string) $request->request->get('salutation'));
            $user->setPronouns((string) $request->request->get('pronouns'));
            $user->setJobRole((string) $request->request->get('job_role'));

            $locale = (string) $request->request->get('preferred_locale');
            if (isset($availableLocales[$locale])) {
                $user->setPreferredLocale($locale);
                $request->setLocale($locale);
                if ($request->hasSession()) {
                    $request->getSession()->set('_locale', $locale);
                }
            }

            $contacts = [];
            foreach (['phone', 'mobile', 'telegram', 'signal', 'matrix'] as $channel) {
                $val = trim((string) $request->request->get('contact_' . $channel));
                if ($val !== '') {
                    $contacts[$channel] = $val;
                }
            }
            $user->setContacts($contacts);

            if ($user->getDisplayName() !== '') {
                $user->setName($user->getDisplayName());
            }

            $newEmail = mb_strtolower(trim((string) $request->request->get('email')));
            $newBackupEmail = mb_strtolower(trim((string) $request->request->get('backup_email')));
            $verificationTarget = null;

            if ($newEmail !== '' && filter_var($newEmail, FILTER_VALIDATE_EMAIL) && $newEmail !== $user->getEmail()) {
                $existing = $userRepository->findOneBy(['email' => $newEmail]);
                if ($existing && $existing->getId() !== $user->getId()) {
                    $this->addFlash('error', $translator->trans('settings.general.email_already_in_use', [], 'settings', $user->getPreferredLocale()));
                    return $this->redirectToRoute('app_settings_general');
                }

                if ($mailer->isConfigured()) {
                    $user->setPendingEmail($newEmail);
                    $verificationTarget = $newEmail;
                } else {
                    $user->setEmail($newEmail);
                    $user->setEmailVerifiedAt(null);
                    $user->setPendingEmail(null);
                }
            }

            if ($newBackupEmail === '') {
                $user->setBackupEmail(null);
                $user->setBackupEmailVerifiedAt(null);
                $user->setPendingBackupEmail(null);
            } elseif (filter_var($newBackupEmail, FILTER_VALIDATE_EMAIL) && $newBackupEmail !== $user->getBackupEmail()) {
                if ($newBackupEmail === $user->getEmail() || $newBackupEmail === $user->getPendingEmail()) {
                    $this->addFlash('error', $translator->trans('settings.general.backup_email_same_as_primary', [], 'settings', $user->getPreferredLocale()));
                    return $this->redirectToRoute('app_settings_general');
                }

                if ($mailer->isConfigured()) {
                    $user->setPendingBackupEmail($newBackupEmail);
                    $verificationTarget ??= $newBackupEmail;
                } else {
                    $user->setBackupEmail($newBackupEmail);
                    $user->setBackupEmailVerifiedAt(null);
                    $user->setPendingBackupEmail(null);
                }
            }

            $userRepository->save($user);

            if ($verificationTarget !== null) {
                try {
                    $this->sendVerificationEmail($user, $verificationTarget, $userRepository, $mailer, $translator);
                    $this->addFlash('success', $translator->trans('settings.general.verification_sent', ['%email%' => $verificationTarget], 'settings', $user->getPreferredLocale()));
                } catch (\Throwable $e) {
                    $this->addFlash('error', $translator->trans('admin.email.test_failed', ['%error%' => $e->getMessage()], 'admin', $user->getPreferredLocale()));
                }
            } else {
                $this->addFlash('success', $translator->trans('settings.general.saved', [], 'settings', $user->getPreferredLocale()));
            }

            return $this->redirectToRoute('app_settings_general');
        }

        return $this->render('settings/general.html.twig', [
            'user' => $user,
            'available_locales' => $availableLocales,
            'mailer_configured' => $mailer->isConfigured(),
            'active_nav' => 'settings_general',
        ]);
    }

    private function sendVerificationEmail(
        User $user,
        string $recipient,
        UserRepository $userRepository,
        DydditMailer $mailer,
        TranslatorInterface $translator,
    ): void {
        $token = bin2hex(random_bytes(24));
        $user->setEmailVerificationToken($token);
        $user->setEmailVerificationExpiresAt(new \DateTimeImmutable('+24 hours'));
        $userRepository->save($user);

        $locale = $user->getPreferredLocale();
        $verifyUrl = $this->generateUrl('app_verify_email', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

        $email = $mailer->createEmail()
            ->to($recipient)
            ->subject($translator->trans('settings.general.verification_subject', [], 'settings', $locale))
            ->text($translator->trans('settings.general.verification_body', [
                '%name%' => $user->getDisplayName(),
                '%url%' => $verifyUrl,
            ], 'settings', $locale));

        $mailer->send($email);
    }
}
