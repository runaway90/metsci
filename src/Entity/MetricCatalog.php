<?php

namespace App\Entity;

use App\Repository\MetricCatalogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MetricCatalogRepository::class)]
#[ORM\Table(name: 'metric_catalog')]
class MetricCatalog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $unit = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?ValueCatalog $suggestedFor = null;

    #[ORM\Column]
    private bool $isSystem = false;

    public function getId(): ?int { return $this->id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getUnit(): ?string { return $this->unit; }
    public function setUnit(?string $unit): static { $this->unit = $unit; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getSuggestedFor(): ?ValueCatalog { return $this->suggestedFor; }
    public function setSuggestedFor(?ValueCatalog $suggestedFor): static { $this->suggestedFor = $suggestedFor; return $this; }

    public function isSystem(): bool { return $this->isSystem; }
    public function setIsSystem(bool $isSystem): static { $this->isSystem = $isSystem; return $this; }
}
