<?php

namespace Syntaxys\Dyddit\StandardEdition\Entity;

use Doctrine\ORM\Mapping as ORM;
use Syntaxys\Dyddit\StandardEdition\Repository\ActivityLogRepository;

#[ORM\Entity(repositoryClass: ActivityLogRepository::class)]
#[ORM\Table(name: 'dyddit_activity_log')]
class ActivityLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $eventKey;

    /** @var array<string, string> */
    #[ORM\Column(type: 'json')]
    private array $context = array();

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, string> $context
     */
    public function __construct(string $eventKey, array $context = array())
    {
        $this->eventKey = $eventKey;
        $this->context = $context;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEventKey(): string
    {
        return $this->eventKey;
    }

    /**
     * @return array<string, string>
     */
    public function getContext(): array
    {
        return $this->context;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
