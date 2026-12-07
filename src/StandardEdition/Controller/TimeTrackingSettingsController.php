<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Service\TimeTrackingSettingsProvider;

#[Route('/time-tracking/settings')]
#[IsGranted('ROLE_ADMIN')]
class TimeTrackingSettingsController extends AbstractController
{
    #[Route('', name: 'app_time_tracking_settings', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        TimeTrackingSettingsProvider $settingsProvider,
        TranslatorInterface $translator,
    ): Response {
        /** @var User $admin */
        $admin = $this->getUser();
        $locale = $admin->getPreferredLocale();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('time_tracking_settings', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $rawRate = str_replace(',', '.', trim((string) $request->request->get('hourly_rate', '')));
            if ($rawRate !== '' && (!is_numeric($rawRate) || (float) $rawRate < 0)) {
                $this->addFlash('error', $translator->trans('tt.settings.invalid_rate', [], 'timetracking', $locale));

                return $this->redirectToRoute('app_time_tracking_settings');
            }

            $settingsProvider->saveForAdmin($admin, [
                'hourly_rate' => $rawRate,
                'currency' => $request->request->get('currency', 'EUR'),
                'date_format' => $request->request->get('date_format', 'd.m.Y'),
                'duration_format' => $request->request->get('duration_format', 'decimal'),
                'rounding_minutes' => $request->request->get('rounding_minutes', 1),
                'billable_default' => $request->request->has('billable_default'),
            ]);

            $this->addFlash('success', $translator->trans('tt.settings.saved', [], 'timetracking', $locale));

            return $this->redirectToRoute('app_time_tracking_settings');
        }

        return $this->render('time_tracking/settings.html.twig', [
            'settings' => $settingsProvider->getForAdmin($admin),
            'active_nav' => 'tt_settings',
        ]);
    }
}
