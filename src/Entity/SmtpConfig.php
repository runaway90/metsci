<?php

namespace App\Entity;

use App\Repository\SmtpConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SmtpConfigRepository::class)]
#[ORM\Table(name: 'smtp_config')]
class SmtpConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $host = null;

    #[ORM\Column(nullable: true)]
    private ?int $port = 587;

    #[ORM\Column(length: 10)]
    private string $encryption = 'tls';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $username = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fromEmail = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $fromName = null;

    public function getId(): ?int { return $this->id; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getHost(): ?string { return $this->host; }
    public function setHost(?string $v): static { $this->host = $v; return $this; }

    public function getPort(): ?int { return $this->port; }
    public function setPort(?int $v): static { $this->port = $v; return $this; }

    public function getEncryption(): string { return $this->encryption; }
    public function setEncryption(string $v): static { $this->encryption = $v; return $this; }

    public function getUsername(): ?string { return $this->username; }
    public function setUsername(?string $v): static { $this->username = $v; return $this; }

    public function getPassword(): ?string { return $this->password; }
    public function setPassword(?string $v): static { $this->password = $v; return $this; }

    public function getFromEmail(): ?string { return $this->fromEmail; }
    public function setFromEmail(?string $v): static { $this->fromEmail = $v; return $this; }

    public function getFromName(): ?string { return $this->fromName; }
    public function setFromName(?string $v): static { $this->fromName = $v; return $this; }
}
