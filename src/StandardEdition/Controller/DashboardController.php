<?php

namespace Syntaxys\Dyddit\StandardEdition\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: array('GET'))]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user->isSuperAdmin()) {
            return $this->redirectToRoute('app_tt_dashboard');
        }

        return $this->redirectToRoute('app_settings_general');
    }
}
