<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\ActivityLogRepository;
use Syntaxys\Dyddit\StandardEdition\Repository\UserRepository;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Syntaxys\Dyddit\StandardEdition\Service\DydditMailer;
use Syntaxys\Dyddit\StandardEdition\Entity\WebauthnCredential;

#[Route('/admin/users')]
class AdminUserController extends AbstractController
{
    #[Route('', name: 'app_admin_users', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        UserRepository $userRepository,
        ActivityLogRepository $activityLogRepository,
        RoleLabelProvider $roleLabelProvider,
        DydditMailer $mailer,
        TranslatorInterface $translator,
        EntityManagerInterface $entityManager,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $locale = $currentUser->getPreferredLocale();
        $isSuperAdmin = $currentUser->isSuperAdmin();

        $allowedInviteRoles = $isSuperAdmin
            ? [User::ROLE_ID_SUPER_ADMIN, User::ROLE_ID_ADMIN, User::ROLE_ID_MEMBER]
            : [User::ROLE_ID_MEMBER];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('admin_users', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $action = (string) $request->request->get('_action', '');

            if ($action === 'invite_user') {
                $email = mb_strtolower(trim((string) $request->request->get('email', '')));
                $name = trim((string) $request->request->get('name', ''));
                $roleId = (int) $request->request->get('role_id', User::ROLE_ID_MEMBER);

                if (!in_array($roleId, $allowedInviteRoles, true)) {
                    throw $this->createAccessDeniedException('Role not permitted.');
                }

                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $this->addFlash('error', $translator->trans('admin.users.invalid_email', [], 'admin', $locale));
                    return $this->redirectToRoute('app_admin_users');
                }

                if ($name === '') {
                    $this->addFlash('error', $translator->trans('admin.users.invalid_name', [], 'admin', $locale));
                    return $this->redirectToRoute('app_admin_users');
                }

                $existing = $userRepository->findOneBy(['email' => $email])
                    ?? $userRepository->findOneBy(['backupEmail' => $email]);
                if ($existing instanceof User) {
                    $this->addFlash('error', $translator->trans('admin.users.email_already_exists', [], 'admin', $locale));
                    return $this->redirectToRoute('app_admin_users');
                }

                $token = bin2hex(random_bytes(24));
                $newUser = new User();
                $newUser->setEmail($email);
                $newUser->setName($name);
                $newUser->setRoleId($roleId);
                $newUser->setIsActive(true);
                $newUser->setPreferredLocale($locale);
                $newUser->setInvitationToken($token);
                $newUser->setInvitationExpiresAt(new \DateTimeImmutable('+7 days'));

                $userRepository->save($newUser);
                $activityLogRepository->record('aside.event.user_invited', array(
                    '%actor%' => $currentUser->getDisplayName(),
                    '%target%' => $newUser->getDisplayName(),
                ));

                $mailSent = $this->sendInvitationEmail($newUser, $token, $roleLabelProvider, $mailer, $translator);

                if ($mailSent) {
                    $this->addFlash('success', $translator->trans('admin.users.invited_mail_sent', ['%email%' => $email], 'admin', $locale));
                } else {
                    $this->addFlash('success', $translator->trans('admin.users.invited_no_mail', ['%email%' => $email], 'admin', $locale));
                }

                return $this->redirectToRoute('app_admin_users');
            }

            if ($action === 'resend_invitation') {
                $targetUser = $this->findManageableTarget($request, $userRepository, $currentUser);
                $token = bin2hex(random_bytes(24));
                $targetUser->setInvitationToken($token);
                $targetUser->setInvitationExpiresAt(new \DateTimeImmutable('+7 days'));
                $userRepository->save($targetUser);

                $activityLogRepository->record('aside.event.user_invited', array(
                    '%actor%' => $currentUser->getDisplayName(),
                    '%target%' => $targetUser->getDisplayName(),
                ));

                $mailSent = $this->sendInvitationEmail($targetUser, $token, $roleLabelProvider, $mailer, $translator);
                if ($mailSent) {
                    $this->addFlash('success', $translator->trans('admin.users.invitation_resent', ['%email%' => $targetUser->getEmail()], 'admin', $locale));
                } else {
                    $this->addFlash('success', $translator->trans('admin.users.invitation_renewed_no_mail', [], 'admin', $locale));
                }

                return $this->redirectToRoute('app_admin_users');
            }

            if ($action === 'change_role') {
                if (!$isSuperAdmin) {
                    throw $this->createAccessDeniedException('Only Super-Admins can change roles.');
                }

                $targetUser = $this->findManageableTarget($request, $userRepository, $currentUser);
                $newRoleId = (int) $request->request->get('role_id', User::ROLE_ID_MEMBER);

                if (!in_array($newRoleId, [User::ROLE_ID_SUPER_ADMIN, User::ROLE_ID_ADMIN, User::ROLE_ID_MEMBER], true)) {
                    throw $this->createAccessDeniedException('Invalid role ID.');
                }

                if ($targetUser->isSuperAdmin() && $targetUser->isActive() && $newRoleId !== User::ROLE_ID_SUPER_ADMIN) {
                    if ($userRepository->countActiveUsersByRoleId(User::ROLE_ID_SUPER_ADMIN) <= 1) {
                        $this->addFlash('error', $translator->trans('admin.users.cannot_downgrade_last_super_admin', [], 'admin', $locale));
                        return $this->redirectToRoute('app_admin_users');
                    }
                }

                $targetUser->setRoleId($newRoleId);
                $userRepository->save($targetUser);

                $this->addFlash('success', $translator->trans('admin.users.role_updated', [], 'admin', $locale));

                return $this->redirectToRoute('app_admin_users');
            }

            if ($action === 'toggle_active') {
                $targetUser = $this->findManageableTarget($request, $userRepository, $currentUser);

                if ($targetUser->isActive()) {
                    if ($targetUser->isSuperAdmin() && $userRepository->countActiveUsersByRoleId(User::ROLE_ID_SUPER_ADMIN) <= 1) {
                        $this->addFlash('error', $translator->trans('admin.users.cannot_deactivate_last_super_admin', [], 'admin', $locale));
                        return $this->redirectToRoute('app_admin_users');
                    }
                    $targetUser->setIsActive(false);
                    $userRepository->save($targetUser);
                    $this->addFlash('success', $translator->trans('admin.users.user_deactivated', [], 'admin', $locale));
                } else {
                    $targetUser->setIsActive(true);
                    $userRepository->save($targetUser);
                    $this->addFlash('success', $translator->trans('admin.users.user_activated', [], 'admin', $locale));
                }

                return $this->redirectToRoute('app_admin_users');
            }
 
            if ($action === 'delete_user') {
                if (!$isSuperAdmin) {
                    throw $this->createAccessDeniedException('Only Super-Admins can delete users.');
                }

                $targetUser = $this->findManageableTarget($request, $userRepository, $currentUser);

                if ($targetUser->isSuperAdmin() && $userRepository->countActiveUsersByRoleId(User::ROLE_ID_SUPER_ADMIN) <= 1) {
                    $this->addFlash('error', $translator->trans('admin.users.cannot_delete_last_super_admin', [], 'admin', $locale));
                    return $this->redirectToRoute('app_admin_users');
                }

                // Zugehörige Passkeys sauber mit entfernen
                $credentials = $entityManager->getRepository(WebauthnCredential::class)->findBy([
                    'userHandle' => $targetUser->getUuid(),
                ]);
                foreach ($credentials as $credential) {
                    $entityManager->remove($credential);
                }

                $entityManager->remove($targetUser);
                $entityManager->flush();

                $this->addFlash('success', $translator->trans('admin.users.user_deleted', [], 'admin', $locale));

                return $this->redirectToRoute('app_admin_users');
            }
        }

        $users = $userRepository->findBy([], ['roleId' => 'ASC', 'name' => 'ASC']);
        $roleLabels = $roleLabelProvider->getAllLabels();
        $activeAdminCount = $userRepository->countActiveUsersByRoleId(User::ROLE_ID_ADMIN);

        $inviteLinks = [];
        foreach ($users as $u) {
            if ($u->isInvitationTokenValid()) {
                $inviteLinks[$u->getId()] = $this->generateUrl(
                    'app_invite_accept',
                    ['token' => $u->getInvitationToken()],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );
            }
        }

        return $this->render('admin/users.html.twig', [
            'users' => $users,
            'role_labels' => $roleLabels,
            'allowed_invite_roles' => $allowedInviteRoles,
            'is_super_admin' => $isSuperAdmin,
            'active_admin_count' => $activeAdminCount,
            'invite_links' => $inviteLinks,
            'mailer_configured' => $mailer->isConfigured(),
            'active_nav' => 'admin_users',
        ]);
    }

    private function findManageableTarget(Request $request, UserRepository $userRepository, User $currentUser): User
    {
        $userId = (int) $request->request->get('user_id', 0);
        $targetUser = $userRepository->find($userId);

        if (!$targetUser instanceof User) {
            throw $this->createNotFoundException('User not found.');
        }

        if ($targetUser->getId() === $currentUser->getId()) {
            throw $this->createAccessDeniedException('You cannot modify your own account here.');
        }
		if (!$currentUser->isSuperAdmin() && !$targetUser->isMember()) {
			throw $this->createAccessDeniedException('Admins can only manage members.');
		}
		return $targetUser;
	}

	private function sendInvitationEmail(
		User $invitedUser,
		string $token,
		RoleLabelProvider $roleLabelProvider,
		DydditMailer $mailer,
		TranslatorInterface $translator,
		): bool {
			if (!$mailer->isConfigured()) {
			return false;
			}
			$locale = $invitedUser->getPreferredLocale();
			$inviteUrl = $this->generateUrl('app_invite_accept', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);
			$roleName = $roleLabelProvider->getLabel($invitedUser->getRoleId());
			try {
				$email = $mailer->createEmail()
				->to($invitedUser->getEmail())
				->subject($translator->trans('admin.users.invite_email_subject', [], 'admin', $locale))
				->text($translator->trans('admin.users.invite_email_body', [
				'%name%' => $invitedUser->getDisplayName(),
				'%role%' => $roleName,
				'%url%' => $inviteUrl,
				], 'admin', $locale));
				$mailer->send($email);
				return true;
			} catch (\Throwable) {
				return false;
			}
		}
}