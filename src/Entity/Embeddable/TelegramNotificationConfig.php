<?php

namespace App\Entity\Embeddable;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class TelegramNotificationConfig
{
    #[ORM\Column(options: ['default' => false])]
    private bool $enabled = false;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $chatId = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $onCheckpoint = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $onAnalysis = true;

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getChatId(): ?string { return $this->chatId; }
    public function setChatId(?string $v): static { $this->chatId = $v; return $this; }

    public function isOnCheckpoint(): bool { return $this->onCheckpoint; }
    public function setOnCheckpoint(bool $v): static { $this->onCheckpoint = $v; return $this; }

    public function isOnAnalysis(): bool { return $this->onAnalysis; }
    public function setOnAnalysis(bool $v): static { $this->onAnalysis = $v; return $this; }
}
