<?php

namespace App\Entity\Embeddable;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class SmsNotificationConfig
{
    #[ORM\Column(options: ['default' => false])]
    private bool $enabled = false;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $phones = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $onCheckpoint = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $onAnalysis = true;

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getPhones(): ?array { return $this->phones; }
    public function setPhones(?array $v): static { $this->phones = $v; return $this; }

    public function isOnCheckpoint(): bool { return $this->onCheckpoint; }
    public function setOnCheckpoint(bool $v): static { $this->onCheckpoint = $v; return $this; }

    public function isOnAnalysis(): bool { return $this->onAnalysis; }
    public function setOnAnalysis(bool $v): static { $this->onAnalysis = $v; return $this; }
}
