<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity;

use Doctrine\ORM\Mapping as ORM;
use Syntaxys\Dyddit\StandardEdition\Repository\TimeEntryRepository;

#[ORM\Entity(repositoryClass: TimeEntryRepository::class)]
#[ORM\Table(name: 'dyddit_time_entry')]
#[ORM\Index(name: 'idx_time_entry_work_date', columns: ['work_date'])]
class TimeEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Task::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Task $task;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $workDate;

    #[ORM\Column(type: 'integer')]
    private int $durationMinutes;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private bool $billable = true;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $appliedHourlyRate = null;

    #[ORM\Column(length: 5, options: ['default' => 'EUR'])]
    private string $appliedCurrency = 'EUR';

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $memberPaidAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $customerBilledAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $startTime = null;

    public function __construct(Task $task, User $user, \DateTimeImmutable $workDate, int $durationMinutes, string $description)
    {
        $this->task = $task;
        $this->user = $user;
        $this->workDate = $workDate;
        $this->durationMinutes = max(1, $durationMinutes);
        $this->description = trim($description);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTask(): Task
    {
        return $this->task;
    }

    public function setTask(Task $task): static
    {
        $this->task = $task;
        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getWorkDate(): \DateTimeImmutable
    {
        return $this->workDate;
    }

    public function setWorkDate(\DateTimeImmutable $workDate): static
    {
        $this->workDate = $workDate;
        return $this;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function setDurationMinutes(int $durationMinutes): static
    {
        $this->durationMinutes = max(1, $durationMinutes);
        return $this;
    }

    public function getDurationHours(): float
    {
        return round($this->durationMinutes / 60, 4);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);
        return $this;
    }

    public function isBillable(): bool
    {
        return $this->billable;
    }

    public function setBillable(bool $billable): static
    {
        $this->billable = $billable;
        return $this;
    }

    public function getAppliedHourlyRate(): ?float
    {
        return $this->appliedHourlyRate !== null ? (float) $this->appliedHourlyRate : null;
    }

    public function setAppliedHourlyRate(?float $rate): static
    {
        $this->appliedHourlyRate = $rate !== null ? number_format(round($rate, 2), 2, '.', '') : null;
        return $this;
    }

    public function getAppliedCurrency(): string
    {
        return $this->appliedCurrency;
    }

    public function setAppliedCurrency(string $currency): static
    {
        $this->appliedCurrency = $currency !== '' ? strtoupper($currency) : 'EUR';
        return $this;
    }

    public function getCalculatedAmount(): float
    {
        if (!$this->billable || $this->appliedHourlyRate === null) {
            return 0.0;
        }

        return round(($this->durationMinutes / 60) * (float) $this->appliedHourlyRate, 2);
    }

    public function getMemberPaidAt(): ?\DateTimeImmutable
    {
        return $this->memberPaidAt;
    }

    public function isMemberPaid(): bool
    {
        return $this->memberPaidAt !== null;
    }

    public function setMemberPaidAt(?\DateTimeImmutable $memberPaidAt): static
    {
        $this->memberPaidAt = $memberPaidAt;
        return $this;
    }

    public function getCustomerBilledAt(): ?\DateTimeImmutable
    {
        return $this->customerBilledAt;
    }

    public function isCustomerBilled(): bool
    {
        return $this->customerBilledAt !== null;
    }

    public function setCustomerBilledAt(?\DateTimeImmutable $customerBilledAt): static
    {
        $this->customerBilledAt = $customerBilledAt;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStartTime(): ?string
    {
        return $this->startTime;
    }

    public function setStartTime(?string $startTime): static
    {
        $trimmed = $startTime !== null ? trim($startTime) : null;
        if ($trimmed !== null && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $trimmed)) {
            $this->startTime = $trimmed;
        } else {
            $this->startTime = null;
        }

        return $this;
    }
}
