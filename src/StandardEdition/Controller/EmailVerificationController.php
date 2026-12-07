<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;

class EmailVerificationController extends AbstractController
{
    #[Route('/verify-email/{token}', name: 'app_verify_email', methods: ['GET'])]
    public function verify(
        string $token,
        UserRepository $userRepository,
        TranslatorInterface $translator,
    ): Response {
        $user = $userRepository->findOneBy(['emailVerificationToken' => $token]);

        if (!$user || !$user->isEmailVerificationTokenValid()) {
            throw $this->createNotFoundException('This verification link is invalid or has expired.');
        }

        $now = new \DateTimeImmutable();
        $locale = $user->getPreferredLocale();

        // Case 1: Pending primary email change
        if ($user->getPendingEmail() !== null) {
            $newEmail = $user->getPendingEmail();
            $existing = $userRepository->findOneBy(['email' => $newEmail]);
            if ($existing && $existing->getId() !== $user->getId()) {
                $user->setPendingEmail(null);
                $user->setEmailVerificationToken(null);
                $user->setEmailVerificationExpiresAt(null);
                $userRepository->save($user);

                $this->addFlash('error', $translator->trans('settings.general.email_already_in_use', [], 'settings', $locale));

                return $this->redirectToRoute($this->getUser() ? 'app_settings_general' : 'app_login');
            }

            $user->setEmail($newEmail);
            $user->setEmailVerifiedAt($now);
            $user->setPendingEmail(null);
        } elseif (!$user->isEmailVerified()) {
            // Initial verification of existing primary email
            $user->setEmailVerifiedAt($now);
        }

        // Case 2: Pending backup email change
        if ($user->getPendingBackupEmail() !== null) {
            $user->setBackupEmail($user->getPendingBackupEmail());
            $user->setBackupEmailVerifiedAt($now);
            $user->setPendingBackupEmail(null);
        } elseif ($user->getBackupEmail() !== null && !$user->isBackupEmailVerified()) {
            $user->setBackupEmailVerifiedAt($now);
        }

        $user->setEmailVerificationToken(null);
        $user->setEmailVerificationExpiresAt(null);
        $userRepository->save($user);

        $this->addFlash('success', $translator->trans('settings.general.email_verified_success', [], 'settings', $locale));

        return $this->redirectToRoute($this->getUser() ? 'app_settings_general' : 'app_login');
    }
}
