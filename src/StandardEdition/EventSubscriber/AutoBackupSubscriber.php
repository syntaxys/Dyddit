<?php

namespace Syntaxys\Dyddit\StandardEdition\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Syntaxys\Dyddit\StandardEdition\Service\EmailBackupService;

class AutoBackupSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EmailBackupService $emailBackupService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::TERMINATE => ['onKernelTerminate', -50],
        ];
    }

    public function onKernelTerminate(TerminateEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ($request->isXmlHttpRequest() || $request->getMethod() !== 'GET') {
            return;
        }

        $path = $request->getPathInfo();
        if (str_starts_with($path, '/_') || str_starts_with($path, '/webauthn')) {
            return;
        }

        $this->emailBackupService->runScheduledIfDue();
    }
}
