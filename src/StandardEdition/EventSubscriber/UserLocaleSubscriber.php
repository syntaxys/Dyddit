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
    private const SUPPORTED_LOCALES = ['de', 'en'];
    private const DEFAULT_LOCALE = 'de';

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

        $request = $event->getRequest();
        $user = $this->security->getUser();

        if ($user instanceof User) {
            $locale = $user->getPreferredLocale();
            $request->setLocale($locale);
            $this->translator->setLocale($locale);
            return;
        }

        // 1. Manueller Sprachwechsel für Gäste (z. B. ?_locale=en auf Login/Setup/Invite/Recovery)
        $queryLocale = $request->query->get('_locale');
        if (is_string($queryLocale) && in_array($queryLocale, self::SUPPORTED_LOCALES, true)) {
            if ($request->hasSession()) {
                $request->getSession()->set('_locale', $queryLocale);
            }
            $request->setLocale($queryLocale);
            $this->translator->setLocale($queryLocale);
            return;
        }

        // 2. Bereits in der Session gespeicherte Wahl des Gastes
        if ($request->hasPreviousSession()) {
            $sessionLocale = $request->getSession()->get('_locale');
            if (is_string($sessionLocale) && in_array($sessionLocale, self::SUPPORTED_LOCALES, true)) {
                $request->setLocale($sessionLocale);
                $this->translator->setLocale($sessionLocale);
                return;
            }
        }

        // 3. Automatische Erkennung aus dem Browser (Accept-Language)
        $preferred = $request->getPreferredLanguage(self::SUPPORTED_LOCALES) ?? self::DEFAULT_LOCALE;
        $request->setLocale($preferred);
        $this->translator->setLocale($preferred);
    }
}
