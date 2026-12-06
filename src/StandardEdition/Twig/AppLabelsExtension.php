<?php

namespace Syntaxys\Dyddit\StandardEdition\Twig;

use Syntaxys\Dyddit\StandardEdition\Service\RoleLabelProvider;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class AppLabelsExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly RoleLabelProvider $labelProvider,
    ) {
    }

    public function getGlobals(): array
    {
        try {
            return [
                'dyddit_labels' => $this->labelProvider->getAllHierarchyLabels(),
                'dyddit_roles' => $this->labelProvider->getAllLabels(),
            ];
        } catch (\Throwable) {
            return [
                'dyddit_labels' => RoleLabelProvider::DEFAULT_HIERARCHY_LABELS,
                'dyddit_roles' => RoleLabelProvider::DEFAULT_LABELS,
            ];
        }
    }
}
