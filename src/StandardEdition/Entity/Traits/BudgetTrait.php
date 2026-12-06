<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait BudgetTrait
{
    public const BUDGET_TYPE_HOURS = 'hours';
    public const BUDGET_TYPE_AMOUNT = 'amount';

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $budgetType = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $budgetValue = null;

    public function getBudgetType(): ?string
    {
        return $this->budgetType;
    }

    public function setBudgetType(?string $budgetType): static
    {
        if ($budgetType !== null && !in_array($budgetType, [self::BUDGET_TYPE_HOURS, self::BUDGET_TYPE_AMOUNT], true)) {
            $budgetType = null;
        }

        $this->budgetType = $budgetType;
        if ($budgetType === null) {
            $this->budgetValue = null;
        }

        return $this;
    }

    public function getBudgetValue(): ?float
    {
        return $this->budgetValue !== null ? (float) $this->budgetValue : null;
    }

    public function getBudgetValueRaw(): string
    {
        return $this->budgetValue !== null ? number_format((float) $this->budgetValue, 2, '.', '') : '';
    }

    public function setBudgetValue(?float $budgetValue): static
    {
        if ($budgetValue === null || $this->budgetType === null) {
            $this->budgetValue = null;
            return $this;
        }

        $this->budgetValue = number_format(round($budgetValue, 2), 2, '.', '');
        return $this;
    }

    public function hasBudget(): bool
    {
        return $this->budgetType !== null && $this->budgetValue !== null && (float) $this->budgetValue > 0;
    }
}
