<?php

namespace App\Entity;

use App\Repository\WebhookRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WebhookRepository::class)]
#[ORM\Table(name: 'webhooks')]
class Webhook
{
    public const EVENT_CHECKPOINT_CREATED = 'checkpoint.created';
    public const EVENT_ANALYSIS_DONE      = 'analysis.done';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 2048)]
    private string $url;

    #[ORM\Column(type: 'json')]
    private array $events = [self::EVENT_CHECKPOINT_CREATED, self::EVENT_ANALYSIS_DONE];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $secret = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastFiredAt = null;

    #[ORM\Column(nullable: true)]
    private ?int $lastStatus = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function setUser(User $user): static { $this->user = $user; return $this; }
    public function getUrl(): string { return $this->url; }
    public function setUrl(string $url): static { $this->url = $url; return $this; }
    public function getEvents(): array { return $this->events; }
    public function setEvents(array $events): static { $this->events = $events; return $this; }
    public function getSecret(): ?string { return $this->secret; }
    public function setSecret(?string $secret): static { $this->secret = $secret; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getLastFiredAt(): ?\DateTimeImmutable { return $this->lastFiredAt; }
    public function setLastFiredAt(\DateTimeImmutable $d): static { $this->lastFiredAt = $d; return $this; }
    public function getLastStatus(): ?int { return $this->lastStatus; }
    public function setLastStatus(?int $s): static { $this->lastStatus = $s; return $this; }

    public function handlesEvent(string $event): bool
    {
        return $this->isActive && in_array($event, $this->events, true);
    }
}
