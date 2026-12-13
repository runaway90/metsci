<?php

namespace App\Entity\Embeddable;

use App\Attribute\Encrypted;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class JiraIntegrationConfig
{
    #[ORM\Column(options: ['default' => false])]
    private bool $enabled = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $url = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $projectKey = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $userEmail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Encrypted]
    private ?string $apiToken = null;

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getUrl(): ?string { return $this->url; }
    public function setUrl(?string $v): static { $this->url = $v; return $this; }

    public function getProjectKey(): ?string { return $this->projectKey; }
    public function setProjectKey(?string $v): static { $this->projectKey = $v; return $this; }

    public function getUserEmail(): ?string { return $this->userEmail; }
    public function setUserEmail(?string $v): static { $this->userEmail = $v; return $this; }

    public function getApiToken(): ?string { return $this->apiToken; }
    public function setApiToken(?string $v): static { $this->apiToken = $v; return $this; }
}
