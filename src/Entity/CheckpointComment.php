<?php

namespace App\Entity;

use App\Repository\CheckpointCommentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CheckpointCommentRepository::class)]
#[ORM\Table(name: 'checkpoint_comments')]
class CheckpointComment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Checkpoint $checkpoint;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $author;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getCheckpoint(): Checkpoint { return $this->checkpoint; }
    public function setCheckpoint(Checkpoint $cp): static { $this->checkpoint = $cp; return $this; }

    public function getAuthor(): User { return $this->author; }
    public function setAuthor(User $user): static { $this->author = $user; return $this; }

    public function getContent(): string { return $this->content; }
    public function setContent(string $content): static { $this->content = $content; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
