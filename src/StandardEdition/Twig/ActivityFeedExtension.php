<?php

namespace Syntaxys\Dyddit\StandardEdition\Twig;

use Syntaxys\Dyddit\StandardEdition\Service\ActivityFeedProvider;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class ActivityFeedExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ActivityFeedProvider $activityFeedProvider,
    ) {
    }

    public function getGlobals(): array
    {
        return array(
            'dyddit_aside_feed' => $this->activityFeedProvider->getFeedForCurrentUser(),
        );
    }
}
