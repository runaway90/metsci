<?php

namespace App\Entity;

use App\Repository\FacebookConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FacebookConfigRepository::class)]
#[ORM\Table(name: 'facebook_config')]
class FacebookConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private bool $enabled = false;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $pageId = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $pageAccessToken = null;

    #[ORM\Column]
    private bool $postOnCheckpoint = true;

    #[ORM\Column]
    private bool $postOnAnalysis = true;

    public function getId(): ?int { return $this->id; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getPageId(): ?string { return $this->pageId; }
    public function setPageId(?string $v): static { $this->pageId = $v; return $this; }

    public function getPageAccessToken(): ?string { return $this->pageAccessToken; }
    public function setPageAccessToken(?string $v): static { $this->pageAccessToken = $v; return $this; }

    public function isPostOnCheckpoint(): bool { return $this->postOnCheckpoint; }
    public function setPostOnCheckpoint(bool $v): static { $this->postOnCheckpoint = $v; return $this; }

    public function isPostOnAnalysis(): bool { return $this->postOnAnalysis; }
    public function setPostOnAnalysis(bool $v): static { $this->postOnAnalysis = $v; return $this; }
}
