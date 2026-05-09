<?php

namespace App\Entity;

use App\Repository\TelegramConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TelegramConfigRepository::class)]
#[ORM\Table(name: 'telegram_config')]
class TelegramConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    #[ORM\Column(length: 256, nullable: true)]
    private ?string $botToken = null;

    public function getId(): ?int { return $this->id; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getBotToken(): ?string { return $this->botToken; }
    public function setBotToken(?string $v): static { $this->botToken = $v; return $this; }
}
