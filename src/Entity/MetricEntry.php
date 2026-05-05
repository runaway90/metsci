<?php

namespace App\Entity;

use App\Repository\MetricEntryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MetricEntryRepository::class)]
#[ORM\Table(name: 'metric_entries')]
#[ORM\UniqueConstraint(name: 'unique_metric_checkpoint', columns: ['metric_id', 'checkpoint_id'])]
class MetricEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'entries')]
    #[ORM\JoinColumn(nullable: false)]
    private Metric $metric;

    #[ORM\ManyToOne(inversedBy: 'metricEntries')]
    #[ORM\JoinColumn(nullable: false)]
    private Checkpoint $checkpoint;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 4, nullable: true)]
    private ?string $value = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column]
    private \DateTimeImmutable $recordedAt;

    public function __construct()
    {
        $this->recordedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getMetric(): Metric { return $this->metric; }
    public function setMetric(Metric $metric): static { $this->metric = $metric; return $this; }

    public function getCheckpoint(): Checkpoint { return $this->checkpoint; }
    public function setCheckpoint(Checkpoint $checkpoint): static { $this->checkpoint = $checkpoint; return $this; }

    public function getValue(): ?string { return $this->value; }
    public function setValue(?string $value): static { $this->value = $value; return $this; }

    public function getComment(): ?string { return $this->comment; }
    public function setComment(?string $comment): static { $this->comment = $comment; return $this; }

    public function getRecordedAt(): \DateTimeImmutable { return $this->recordedAt; }
}
