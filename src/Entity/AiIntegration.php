<?php

namespace App\Entity;

use App\Repository\AiIntegrationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AiIntegrationRepository::class)]
#[ORM\Table(name: 'ai_integration')]
class AiIntegration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** anthropic | openai | google | github */
    #[ORM\Column(length: 32)]
    private string $provider;

    #[ORM\Column(length: 512)]
    private string $apiKey;

    #[ORM\Column(length: 100)]
    private string $selectedModel;

    #[ORM\Column]
    private bool $isActive = false;

    /** null | ok | error */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $lastStatus = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $lastStatusMessage = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastTestedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getProvider(): string { return $this->provider; }
    public function setProvider(string $provider): static { $this->provider = $provider; return $this; }

    public function getApiKey(): string { return $this->apiKey; }
    public function setApiKey(string $apiKey): static { $this->apiKey = $apiKey; return $this; }

    public function getMaskedKey(): string
    {
        $key = $this->apiKey;
        if (strlen($key) <= 8) return str_repeat('•', strlen($key));
        return substr($key, 0, 6) . '••••••••••••' . substr($key, -4);
    }

    public function getSelectedModel(): string { return $this->selectedModel; }
    public function setSelectedModel(string $selectedModel): static { $this->selectedModel = $selectedModel; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getLastStatus(): ?string { return $this->lastStatus; }
    public function setLastStatus(?string $lastStatus): static { $this->lastStatus = $lastStatus; return $this; }

    public function getLastStatusMessage(): ?string { return $this->lastStatusMessage; }
    public function setLastStatusMessage(?string $msg): static { $this->lastStatusMessage = $msg; return $this; }

    public function getLastTestedAt(): ?\DateTimeImmutable { return $this->lastTestedAt; }
    public function setLastTestedAt(?\DateTimeImmutable $dt): static { $this->lastTestedAt = $dt; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
