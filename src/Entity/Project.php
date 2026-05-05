<?php

namespace App\Entity;

use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\Table(name: 'projects')]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $charter = null;

    #[ORM\Column(length: 50)]
    private string $status = 'active';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $manager;

    #[ORM\OneToMany(targetEntity: ProjectValue::class, mappedBy: 'project', cascade: ['persist', 'remove'])]
    private Collection $values;

    #[ORM\OneToMany(targetEntity: Checkpoint::class, mappedBy: 'project', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['date' => 'ASC'])]
    private Collection $checkpoints;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->values = new ArrayCollection();
        $this->checkpoints = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function getCharter(): ?string { return $this->charter; }
    public function setCharter(?string $charter): static { $this->charter = $charter; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }

    public function getManager(): User { return $this->manager; }
    public function setManager(User $manager): static { $this->manager = $manager; return $this; }

    public function getValues(): Collection { return $this->values; }
    public function getCheckpoints(): Collection { return $this->checkpoints; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(?\DateTimeImmutable $startDate): static { $this->startDate = $startDate; return $this; }
    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $endDate): static { $this->endDate = $endDate; return $this; }
}
