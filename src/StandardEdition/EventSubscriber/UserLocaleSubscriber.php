<?php

namespace Syntaxys\Dyddit\StandardEdition\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;

class UserLocaleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly LocaleAwareInterface $translator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            KernelEvents::REQUEST => [['onKernelRequest', 7]],
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof User && $event->getRequest()->hasSession()) {
            $event->getRequest()->getSession()->set('_locale', $user->getPreferredLocale());
        }
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if ($user instanceof User) {
            $locale = $user->getPreferredLocale();
            $event->getRequest()->setLocale($locale);
            $this->translator->setLocale($locale);
        }
    }
}
