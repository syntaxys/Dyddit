<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;
use Syntaxys\Dyddit\StandardEdition\Service\DatabaseInitializer;
use Syntaxys\Dyddit\StandardEdition\Service\DydditMailer;

class SecurityController extends AbstractController
{
    #[Route('/setup', name: 'app_setup')]
    public function setup(
        UserRepository $userRepository,
        DatabaseInitializer $databaseInitializer,
    ): Response {
        $databaseInitializer->ensureSchemaExists();

        if ($userRepository->hasAnyUser()) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/auth.html.twig', [
            'mode' => 'setup',
        ]);
    }

    #[Route('/login', name: 'app_login')]
    public function login(
        UserRepository $userRepository,
        DatabaseInitializer $databaseInitializer,
        AuthenticationUtils $authenticationUtils,
        DydditMailer $mailer,
    ): Response {
        $databaseInitializer->ensureSchemaExists();

        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        if (!$userRepository->hasAnyUser()) {
            return $this->redirectToRoute('app_setup');
        }

        return $this->render('security/auth.html.twig', [
            'mode' => 'login',
            'last_username' => $authenticationUtils->getLastUsername(),
            'login_error' => $authenticationUtils->getLastAuthenticationError(),
            'mailer_configured' => $mailer->isConfigured(),
        ]);
    }

    #[Route('/recovery/{token}', name: 'app_recovery', methods: ['GET'])]
    public function recovery(
        string $token,
        Request $request,
        UserRepository $userRepository,
    ): Response {
        $user = $userRepository->findOneBy(['recoveryToken' => $token]);

        if (!$user || !$user->isRecoveryTokenValid()) {
            throw $this->createNotFoundException('This recovery link is invalid or has expired.');
        }

        $request->getSession()->set('recovery_verified_user_uuid', $user->getUuid());

        return $this->render('security/auth.html.twig', [
            'mode' => 'recovery',
            'recovery_user' => $user,
        ]);
    }

    #[Route('/invite/{token}', name: 'app_invite_accept', methods: ['GET', 'POST'])]
    public function acceptInvite(
        string $token,
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        TranslatorInterface $translator,
    ): Response {
        $invitedUser = $userRepository->findOneBy(['invitationToken' => $token]);

        if (!$invitedUser || !$invitedUser->isActive() || !$invitedUser->isInvitationTokenValid()) {
            $this->addFlash('error', $translator->trans('auth.invite.invalid_or_expired', [], 'auth'));

            return $this->redirectToRoute('app_login');
        }
        
        $currentUser = $this->getUser();
        if ($currentUser instanceof User) {
            return $this->render('security/auth.html.twig', [
                'mode' => 'invite_already_logged_in',
                'invited_user' => $invitedUser,
                'invite_token' => $token,
            ]);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('invite_password_' . $token, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $name = trim((string) $request->request->get('name', ''));
            if ($name !== '') {
                $invitedUser->setName($name);
            }

            $newPassword = (string) $request->request->get('password');
            $confirmPassword = (string) $request->request->get('password_confirm');

            if (mb_strlen($newPassword) < 10) {
                $this->addFlash('error', $translator->trans('auth.reset.password_too_short', [], 'auth'));
                return $this->redirectToRoute('app_invite_accept', ['token' => $token]);
            }

            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', $translator->trans('auth.reset.password_mismatch', [], 'auth'));
                return $this->redirectToRoute('app_invite_accept', ['token' => $token]);
            }

            $invitedUser->setPassword($passwordHasher->hashPassword($invitedUser, $newPassword));
            $invitedUser->setInvitationToken(null);
            $invitedUser->setInvitationExpiresAt(null);
            $invitedUser->setEmailVerifiedAt(new \DateTimeImmutable());
            $invitedUser->setIsActive(true);
            $userRepository->save($invitedUser);

            $this->addFlash('success', $translator->trans('auth.invite.password_activated', [], 'auth'));

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/auth.html.twig', [
            'mode' => 'invite',
            'invited_user' => $invitedUser,
            'invite_token' => $token,
        ]);
    }

    #[Route('/invite/{token}/switch-account', name: 'app_invite_switch_account', methods: ['POST'])]
    public function switchAccountForInvite(
        string $token,
        Request $request,
        \Symfony\Bundle\SecurityBundle\Security $security,
    ): Response {
        if (!$this->isCsrfTokenValid('invite_switch_' . $token, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($this->getUser()) {
            $security->logout(false);
        }

        return $this->redirectToRoute('app_invite_accept', ['token' => $token]);
    }

    #[Route('/reset-password', name: 'app_forgot_password', methods: ['GET', 'POST'])]
    public function forgotPassword(
        Request $request,
        UserRepository $userRepository,
        DydditMailer $mailer,
        TranslatorInterface $translator,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        if (!$mailer->isConfigured()) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('forgot_password', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $emailInput = mb_strtolower(trim((string) $request->request->get('email')));
            if ($emailInput !== '' && filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
                $user = $userRepository->findOneBy(['email' => $emailInput])
                    ?? $userRepository->findOneBy(['backupEmail' => $emailInput]);

                if ($user) {
                    $token = bin2hex(random_bytes(24));
                    $user->setPasswordResetToken($token);
                    $user->setPasswordResetExpiresAt(new \DateTimeImmutable('+1 hour'));
                    $userRepository->save($user);

                    $locale = $user->getPreferredLocale();
                    $resetUrl = $this->generateUrl('app_reset_password_confirm', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

                    try {
                        $email = $mailer->createEmail()
                            ->to($emailInput)
                            ->subject($translator->trans('auth.reset.email_subject', [], 'auth', $locale))
                            ->text($translator->trans('auth.reset.email_body', [
                                '%name%' => $user->getDisplayName(),
                                '%url%' => $resetUrl,
                            ], 'auth', $locale));
                        $mailer->send($email);
                    } catch (\Throwable) {
                    }
                }
            }

            $this->addFlash('success', $translator->trans('auth.reset.request_sent', [], 'auth'));

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/auth.html.twig', [
            'mode' => 'forgot_password',
        ]);
    }

    #[Route('/reset-password/{token}', name: 'app_reset_password_confirm', methods: ['GET', 'POST'])]
    public function resetPasswordConfirm(
        string $token,
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        TranslatorInterface $translator,
    ): Response {
        $user = $userRepository->findOneBy(['passwordResetToken' => $token]);

        if (!$user || !$user->isPasswordResetTokenValid()) {
            throw $this->createNotFoundException('This password reset link is invalid or has expired.');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('reset_password_confirm', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $newPassword = (string) $request->request->get('password');
            $confirmPassword = (string) $request->request->get('password_confirm');

            if (mb_strlen($newPassword) < 10) {
                $this->addFlash('error', $translator->trans('auth.reset.password_too_short', [], 'auth'));
                return $this->redirectToRoute('app_reset_password_confirm', ['token' => $token]);
            }

            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', $translator->trans('auth.reset.password_mismatch', [], 'auth'));
                return $this->redirectToRoute('app_reset_password_confirm', ['token' => $token]);
            }

            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $user->setPasswordResetToken(null);
            $user->setPasswordResetExpiresAt(null);
            $userRepository->save($user);

            $this->addFlash('success', $translator->trans('auth.reset.password_updated', [], 'auth'));

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/auth.html.twig', [
            'mode' => 'reset_password',
            'reset_user' => $user,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method is intercepted by the logout key on your firewall.');
    }
}
