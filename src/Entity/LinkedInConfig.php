<?php

namespace App\Entity;

use App\Repository\LinkedInConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LinkedInConfigRepository::class)]
#[ORM\Table(name: 'linkedin_config')]
class LinkedInConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    /** Numeric organization ID (from company page URL) */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $organizationId = null;

    /** OAuth 2.0 access token with w_organization_social scope */
    #[ORM\Column(length: 512, nullable: true)]
    private ?string $accessToken = null;

    #[ORM\Column]
    private bool $postOnCheckpoint = true;

    #[ORM\Column]
    private bool $postOnAnalysis = true;

    public function getId(): ?int { return $this->id; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getOrganizationId(): ?string { return $this->organizationId; }
    public function setOrganizationId(?string $v): static { $this->organizationId = $v; return $this; }

    public function getAccessToken(): ?string { return $this->accessToken; }
    public function setAccessToken(?string $v): static { $this->accessToken = $v; return $this; }

    public function isPostOnCheckpoint(): bool { return $this->postOnCheckpoint; }
    public function setPostOnCheckpoint(bool $v): static { $this->postOnCheckpoint = $v; return $this; }

    public function isPostOnAnalysis(): bool { return $this->postOnAnalysis; }
    public function setPostOnAnalysis(bool $v): static { $this->postOnAnalysis = $v; return $this; }
}
