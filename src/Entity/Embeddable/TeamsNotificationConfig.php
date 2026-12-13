<?php

namespace App\Entity\Embeddable;

use App\Attribute\Encrypted;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class TeamsNotificationConfig
{
    #[ORM\Column(options: ['default' => false])]
    private bool $enabled = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Encrypted]
    private ?string $webhookUrl = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $notifyOnCheckpoint = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $notifyOnAnalysis = true;

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getWebhookUrl(): ?string { return $this->webhookUrl; }
    public function setWebhookUrl(?string $v): static { $this->webhookUrl = $v; return $this; }

    public function isNotifyOnCheckpoint(): bool { return $this->notifyOnCheckpoint; }
    public function setNotifyOnCheckpoint(bool $v): static { $this->notifyOnCheckpoint = $v; return $this; }

    public function isNotifyOnAnalysis(): bool { return $this->notifyOnAnalysis; }
    public function setNotifyOnAnalysis(bool $v): static { $this->notifyOnAnalysis = $v; return $this; }
}
