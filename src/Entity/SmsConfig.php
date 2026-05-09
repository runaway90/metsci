<?php

namespace App\Entity;

use App\Repository\SmsConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SmsConfigRepository::class)]
#[ORM\Table(name: 'sms_config')]
class SmsConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $twilioSid = null;

    #[ORM\Column(length: 256, nullable: true)]
    private ?string $twilioToken = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $fromNumber = null;

    public function getId(): ?int { return $this->id; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getTwilioSid(): ?string { return $this->twilioSid; }
    public function setTwilioSid(?string $v): static { $this->twilioSid = $v; return $this; }

    public function getTwilioToken(): ?string { return $this->twilioToken; }
    public function setTwilioToken(?string $v): static { $this->twilioToken = $v; return $this; }

    public function getFromNumber(): ?string { return $this->fromNumber; }
    public function setFromNumber(?string $v): static { $this->fromNumber = $v; return $this; }
}
