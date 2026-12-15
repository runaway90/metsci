<?php

namespace App\Entity;

use App\Repository\MetricRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MetricRepository::class)]
#[ORM\Table(name: 'metrics')]
class Metric
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'metrics')]
    #[ORM\JoinColumn(nullable: false)]
    private ProjectValue $projectValue;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?MetricCatalog $catalogEntry = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 1, max: 255)]
    private string $name;

    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $unit = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $description = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private \DateTimeImmutable $addedAt;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 4, nullable: true)]
    private ?string $target = null;

    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: ['up', 'down'])]
    private string $targetDirection = 'up';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $metricAnalysis = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $metricAnalyzedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Checkpoint $addedAtCheckpoint = null;

    #[ORM\OneToMany(targetEntity: MetricEntry::class, mappedBy: 'metric', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['checkpoint' => 'ASC'])]
    private Collection $entries;

    public function __construct()
    {
        $this->addedAt = new \DateTimeImmutable();
        $this->entries = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getProjectValue(): ProjectValue { return $this->projectValue; }
    public function setProjectValue(ProjectValue $projectValue): static { $this->projectValue = $projectValue; return $this; }

    public function getCatalogEntry(): ?MetricCatalog { return $this->catalogEntry; }
    public function setCatalogEntry(?MetricCatalog $catalogEntry): static { $this->catalogEntry = $catalogEntry; return $this; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getUnit(): ?string { return $this->unit; }
    public function setUnit(?string $unit): static { $this->unit = $unit; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    public function getAddedAt(): \DateTimeImmutable { return $this->addedAt; }

    public function getAddedAtCheckpoint(): ?Checkpoint { return $this->addedAtCheckpoint; }
    public function setAddedAtCheckpoint(?Checkpoint $checkpoint): static { $this->addedAtCheckpoint = $checkpoint; return $this; }

    public function getEntries(): Collection { return $this->entries; }

    public function getTarget(): ?float { return $this->target !== null ? (float) $this->target : null; }
    public function setTarget(?float $t): static { $this->target = $t !== null ? (string) $t : null; return $this; }

    public function getTargetDirection(): string { return $this->targetDirection; }
    public function setTargetDirection(string $d): static { $this->targetDirection = $d; return $this; }

    public function getTargetProgress(?float $current): ?float
    {
        if ($this->target === null || $current === null || (float)$this->target == 0) return null;
        return round(($current / (float)$this->target) * 100, 1);
    }

    public function getMetricAnalysis(): ?array { return $this->metricAnalysis; }
    public function setMetricAnalysis(?array $a): static { $this->metricAnalysis = $a; return $this; }

    public function getMetricAnalyzedAt(): ?\DateTimeImmutable { return $this->metricAnalyzedAt; }
    public function setMetricAnalyzedAt(?\DateTimeImmutable $d): static { $this->metricAnalyzedAt = $d; return $this; }
}
