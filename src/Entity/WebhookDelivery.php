<?php

namespace App\Entity;

use App\Repository\WebhookDeliveryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WebhookDeliveryRepository::class)]
#[ORM\Table(name: 'webhook_deliveries')]
#[ORM\Index(columns: ['webhook_id', 'created_at'], name: 'idx_wdel_webhook_created')]
class WebhookDelivery
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Webhook $webhook;

    #[ORM\Column(length: 64)]
    private string $event;

    #[ORM\Column(nullable: true)]
    private ?int $httpStatus = null;

    #[ORM\Column]
    private bool $success = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column]
    private int $attempt = 1;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getWebhook(): Webhook { return $this->webhook; }
    public function setWebhook(Webhook $w): static { $this->webhook = $w; return $this; }

    public function getEvent(): string { return $this->event; }
    public function setEvent(string $e): static { $this->event = $e; return $this; }

    public function getHttpStatus(): ?int { return $this->httpStatus; }
    public function setHttpStatus(?int $s): static { $this->httpStatus = $s; return $this; }

    public function isSuccess(): bool { return $this->success; }
    public function setSuccess(bool $s): static { $this->success = $s; return $this; }

    public function getErrorMessage(): ?string { return $this->errorMessage; }
    public function setErrorMessage(?string $m): static { $this->errorMessage = $m; return $this; }

    public function getAttempt(): int { return $this->attempt; }
    public function setAttempt(int $a): static { $this->attempt = $a; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
