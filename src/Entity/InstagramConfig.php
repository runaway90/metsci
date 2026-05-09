<?php

namespace App\Entity;

use App\Repository\InstagramConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InstagramConfigRepository::class)]
#[ORM\Table(name: 'instagram_config')]
class InstagramConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    /** Instagram Business Account ID (numeric) */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $igUserId = null;

    /** Facebook Page Access Token with instagram_basic + instagram_content_publish scopes */
    #[ORM\Column(length: 512, nullable: true)]
    private ?string $pageAccessToken = null;

    /** Public image URL attached to every post (required by Instagram feed API) */
    #[ORM\Column(length: 512, nullable: true)]
    private ?string $defaultImageUrl = null;

    #[ORM\Column]
    private bool $postOnCheckpoint = true;

    #[ORM\Column]
    private bool $postOnAnalysis = true;

    public function getId(): ?int { return $this->id; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getIgUserId(): ?string { return $this->igUserId; }
    public function setIgUserId(?string $v): static { $this->igUserId = $v; return $this; }

    public function getPageAccessToken(): ?string { return $this->pageAccessToken; }
    public function setPageAccessToken(?string $v): static { $this->pageAccessToken = $v; return $this; }

    public function getDefaultImageUrl(): ?string { return $this->defaultImageUrl; }
    public function setDefaultImageUrl(?string $v): static { $this->defaultImageUrl = $v; return $this; }

    public function isPostOnCheckpoint(): bool { return $this->postOnCheckpoint; }
    public function setPostOnCheckpoint(bool $v): static { $this->postOnCheckpoint = $v; return $this; }

    public function isPostOnAnalysis(): bool { return $this->postOnAnalysis; }
    public function setPostOnAnalysis(bool $v): static { $this->postOnAnalysis = $v; return $this; }
}
