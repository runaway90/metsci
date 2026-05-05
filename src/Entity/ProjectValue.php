<?php

namespace App\Entity;

use App\Repository\ProjectValueRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectValueRepository::class)]
#[ORM\Table(name: 'project_values')]
class ProjectValue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'values')]
    #[ORM\JoinColumn(nullable: false)]
    private Project $project;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?ValueCatalog $catalogEntry = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private \DateTimeImmutable $addedAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Checkpoint $addedAtCheckpoint = null;

    #[ORM\OneToMany(targetEntity: Metric::class, mappedBy: 'projectValue', cascade: ['persist', 'remove'])]
    private Collection $metrics;

    public function __construct()
    {
        $this->addedAt = new \DateTimeImmutable();
        $this->metrics = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getProject(): Project { return $this->project; }
    public function setProject(Project $project): static { $this->project = $project; return $this; }

    public function getCatalogEntry(): ?ValueCatalog { return $this->catalogEntry; }
    public function setCatalogEntry(?ValueCatalog $catalogEntry): static { $this->catalogEntry = $catalogEntry; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getAddedAt(): \DateTimeImmutable { return $this->addedAt; }

    public function getAddedAtCheckpoint(): ?Checkpoint { return $this->addedAtCheckpoint; }
    public function setAddedAtCheckpoint(?Checkpoint $checkpoint): static { $this->addedAtCheckpoint = $checkpoint; return $this; }

    public function getMetrics(): Collection { return $this->metrics; }
}
