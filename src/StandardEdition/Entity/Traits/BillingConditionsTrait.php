<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

trait BillingConditionsTrait
{
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $hourlyRate = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $currency = null;

    public function getHourlyRate(): ?float
    {
        return $this->hourlyRate !== null ? (float) $this->hourlyRate : null;
    }

    public function getHourlyRateRaw(): string
    {
        return $this->hourlyRate !== null ? number_format((float) $this->hourlyRate, 2, '.', '') : '';
    }

    public function setHourlyRate(?float $hourlyRate): static
    {
        $this->hourlyRate = $hourlyRate !== null ? number_format(round($hourlyRate, 2), 2, '.', '') : null;
        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(?string $currency): static
    {
        $cleaned = $currency !== null ? strtoupper(mb_substr(preg_replace('/[^A-Za-z]/', '', $currency) ?: '', 0, 5)) : null;
        $this->currency = ($cleaned !== '') ? $cleaned : null;
        return $this;
    }
}
