<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Entity\WebauthnCredential;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;
use Syntaxys\Dyddit\StandardEdition\Service\PasskeyMetadataResolver;

#[Route('/settings/security')]
class SecuritySettingsController extends AbstractController
{
    #[Route('', name: 'app_settings_security', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        TranslatorInterface $translator,
        PasskeyMetadataResolver $metadataResolver,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $locale = $user->getPreferredLocale();

        $credentialRepo = $entityManager->getRepository(WebauthnCredential::class);
        $passkeys = $credentialRepo->findBy(
            ['userHandle' => $user->getUuid()],
            ['createdAt' => 'ASC', 'id' => 'ASC']
        );

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('settings_security', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', 'save_password');

            if ($action === 'rename_passkey') {
                $passkeyId = (string) $request->request->get('passkey_id');
                $credential = $credentialRepo->find($passkeyId);

                if (!$credential instanceof WebauthnCredential || $credential->getUserHandle() !== $user->getUuid()) {
                    throw $this->createAccessDeniedException('Passkey not found.');
                }

                $label = mb_substr(trim((string) $request->request->get('label', '')), 0, 100);
                $credential->setLabel($label);
                $entityManager->flush();

                $this->addFlash('success', $translator->trans('settings.security.passkey_renamed', [], 'settings', $locale));

                return $this->redirectToRoute('app_settings_security');
            }

            if ($action === 'delete_passkey') {
                $passkeyId = (string) $request->request->get('passkey_id');
                $credential = $credentialRepo->find($passkeyId);

                if (!$credential instanceof WebauthnCredential || $credential->getUserHandle() !== $user->getUuid()) {
                    throw $this->createAccessDeniedException('Passkey not found.');
                }

                if (count($passkeys) <= 1 && !$user->hasPassword()) {
                    $this->addFlash('error', $translator->trans('settings.security.cannot_delete_last_auth', [], 'settings', $locale));

                    return $this->redirectToRoute('app_settings_security');
                }

                $entityManager->remove($credential);
                $entityManager->flush();

                $this->addFlash('success', $translator->trans('settings.security.passkey_deleted', [], 'settings', $locale));

                return $this->redirectToRoute('app_settings_security');
            }

            if ($action === 'remove_password') {
                if (count($passkeys) === 0) {
                    $this->addFlash('error', $translator->trans('settings.security.cannot_remove_last_auth', [], 'settings', $locale));

                    return $this->redirectToRoute('app_settings_security');
                }

                $user->setPassword(null);
                $userRepository->save($user);
                $this->addFlash('success', $translator->trans('settings.security.password_removed', [], 'settings', $locale));

                return $this->redirectToRoute('app_settings_security');
            }

            $newPassword = (string) $request->request->get('new_password');
            $confirmPassword = (string) $request->request->get('confirm_password');

            if (mb_strlen($newPassword) < 10) {
                $this->addFlash('error', $translator->trans('auth.reset.password_too_short', [], 'auth', $locale));

                return $this->redirectToRoute('app_settings_security');
            }

            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', $translator->trans('auth.reset.password_mismatch', [], 'auth', $locale));

                return $this->redirectToRoute('app_settings_security');
            }

            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $userRepository->save($user);

            $this->addFlash('success', $translator->trans('settings.security.password_saved', [], 'settings', $locale));

            return $this->redirectToRoute('app_settings_security');
        }

        $passkeyMeta = [];
        foreach ($passkeys as $pk) {
            $passkeyMeta[$pk->getId()] = [
                'provider' => $metadataResolver->resolveProvider($pk),
                'transports' => $metadataResolver->resolveTransportLabels($pk),
            ];
        }

        return $this->render('settings/security.html.twig', [
            'user' => $user,
            'passkeys' => $passkeys,
            'passkey_meta' => $passkeyMeta,
            'current_passkey_id' => $request->getSession()->get('dyddit.current_passkey_id'),
            'passkey_count' => count($passkeys),
            'active_nav' => 'settings_security',
        ]);
    }
}
