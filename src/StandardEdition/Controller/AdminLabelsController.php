<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;

#[Route('/admin/labels')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class AdminLabelsController extends AbstractController
{
    #[Route('', name: 'app_admin_labels', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        RoleLabelProvider $roleLabelProvider,
        TranslatorInterface $translator,
    ): Response {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $locale = $currentUser->getPreferredLocale();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('admin_labels', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $roleLabelProvider->saveLabels(
                (string) $request->request->get('role_0_label', ''),
                (string) $request->request->get('role_1_label', ''),
                (string) $request->request->get('role_2_label', ''),
            );

            $roleLabelProvider->saveHierarchyLabels([
                'level1_singular' => (string) $request->request->get('level1_singular', ''),
                'level1_plural' => (string) $request->request->get('level1_plural', ''),
                'level2_singular' => (string) $request->request->get('level2_singular', ''),
                'level2_plural' => (string) $request->request->get('level2_plural', ''),
                'level3_singular' => (string) $request->request->get('level3_singular', ''),
                'level3_plural' => (string) $request->request->get('level3_plural', ''),
            ]);

            $this->addFlash('success', $translator->trans('admin.labels.saved', [], 'admin', $locale));

            return $this->redirectToRoute('app_admin_labels');
        }

        return $this->render('admin/labels.html.twig', [
            'role_labels' => $roleLabelProvider->getAllLabels(),
            'hierarchy_labels' => $roleLabelProvider->getAllHierarchyLabels(),
            'active_nav' => 'admin_labels',
        ]);
    }
}
