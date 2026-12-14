<?php

namespace App\Entity;

use App\Repository\ApiTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ApiTokenRepository::class)]
#[ORM\Table(name: 'api_tokens')]
class ApiToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 64, unique: true)]
    private string $tokenHash;

    #[ORM\Column(type: 'json')]
    private array $scopes = ['read'];

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastUsedAt = null;

    private ?string $plainToken = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function generate(User $user, string $name, array $scopes = ['read']): self
    {
        $plain = 'mts_' . bin2hex(random_bytes(32));
        $token = new self();
        $token->user = $user;
        $token->name = $name;
        $token->scopes = $scopes;
        $token->tokenHash = hash('sha256', $plain);
        $token->plainToken = $plain;
        return $token;
    }

    public static function hashToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getName(): string { return $this->name; }
    public function getTokenHash(): string { return $this->tokenHash; }
    public function getScopes(): array { return $this->scopes; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getLastUsedAt(): ?\DateTimeImmutable { return $this->lastUsedAt; }
    public function setLastUsedAt(\DateTimeImmutable $d): static { $this->lastUsedAt = $d; return $this; }
    public function getPlainToken(): ?string { return $this->plainToken; }
    public function getPreview(): string { return substr($this->plainToken ?? '****', 0, 10) . '…'; }
}
