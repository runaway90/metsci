<?php

namespace App\Entity;

use App\Entity\Embeddable\EmailNotificationConfig;
use App\Entity\Embeddable\JiraIntegrationConfig;
use App\Entity\Embeddable\SmsNotificationConfig;
use App\Entity\Embeddable\TeamsNotificationConfig;
use App\Entity\Embeddable\TelegramNotificationConfig;
use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\Table(name: 'projects')]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 255)]
    private string $title;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $charter = null;

    #[ORM\Column(length: 50)]
    #[Assert\Choice(choices: ['active', 'completed', 'archived'])]
    private string $status = 'active';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $manager;

    #[ORM\OneToMany(targetEntity: ProjectValue::class, mappedBy: 'project', cascade: ['persist', 'remove'])]
    private Collection $values;

    #[ORM\OneToMany(targetEntity: Checkpoint::class, mappedBy: 'project', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['date' => 'ASC'])]
    private Collection $checkpoints;

    #[ORM\OneToMany(targetEntity: ProjectMember::class, mappedBy: 'project', cascade: ['persist', 'remove'])]
    private Collection $members;

    #[ORM\OneToMany(targetEntity: ProjectInvitation::class, mappedBy: 'project', cascade: ['persist', 'remove'])]
    private Collection $invitations;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $perValuePrompt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $crossCuttingPrompt = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $trendsAnalysis = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $trendsAnalyzedAt = null;

    // Per-project integration configs (data lives in the projects table via embeddables)

    #[ORM\Embedded(class: EmailNotificationConfig::class, columnPrefix: 'notify_')]
    private EmailNotificationConfig $email;

    #[ORM\Embedded(class: SmsNotificationConfig::class, columnPrefix: 'sms_')]
    private SmsNotificationConfig $sms;

    #[ORM\Embedded(class: TeamsNotificationConfig::class, columnPrefix: 'teams_')]
    private TeamsNotificationConfig $teams;

    #[ORM\Embedded(class: TelegramNotificationConfig::class, columnPrefix: 'telegram_')]
    private TelegramNotificationConfig $telegram;

    #[ORM\Embedded(class: JiraIntegrationConfig::class, columnPrefix: 'jira_')]
    private JiraIntegrationConfig $jira;

    // Social media: per-project enable/disable; credentials are global
    #[ORM\Column]
    private bool $facebookEnabled = false;

    #[ORM\Column]
    private bool $instagramEnabled = false;

    #[ORM\Column]
    private bool $linkedinEnabled = false;

    #[ORM\Column]
    private bool $isPublic = false;

    #[ORM\Column(length: 255, nullable: true, unique: true)]
    private ?string $slug = null;

    public function __construct()
    {
        $this->createdAt  = new \DateTimeImmutable();
        $this->values     = new ArrayCollection();
        $this->checkpoints = new ArrayCollection();
        $this->members    = new ArrayCollection();
        $this->invitations = new ArrayCollection();
        $this->email      = new EmailNotificationConfig();
        $this->sms        = new SmsNotificationConfig();
        $this->teams      = new TeamsNotificationConfig();
        $this->telegram   = new TelegramNotificationConfig();
        $this->jira       = new JiraIntegrationConfig();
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

    public function getMembers(): Collection { return $this->members; }
    public function getInvitations(): Collection { return $this->invitations; }

    public function getManager(): User { return $this->manager; }
    public function setManager(User $manager): static { $this->manager = $manager; return $this; }

    public function getValues(): Collection { return $this->values; }
    public function getCheckpoints(): Collection { return $this->checkpoints; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getStartDate(): ?\DateTimeImmutable { return $this->startDate; }
    public function setStartDate(?\DateTimeImmutable $d): static { $this->startDate = $d; return $this; }

    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $d): static { $this->endDate = $d; return $this; }

    public function getPerValuePrompt(): ?string { return $this->perValuePrompt; }
    public function setPerValuePrompt(?string $p): static { $this->perValuePrompt = $p; return $this; }

    public function getCrossCuttingPrompt(): ?string { return $this->crossCuttingPrompt; }
    public function setCrossCuttingPrompt(?string $p): static { $this->crossCuttingPrompt = $p; return $this; }

    public function getTrendsAnalysis(): ?array { return $this->trendsAnalysis; }
    public function setTrendsAnalysis(?array $a): static { $this->trendsAnalysis = $a; return $this; }

    public function getTrendsAnalyzedAt(): ?\DateTimeImmutable { return $this->trendsAnalyzedAt; }
    public function setTrendsAnalyzedAt(?\DateTimeImmutable $d): static { $this->trendsAnalyzedAt = $d; return $this; }

    // ── Integration config accessors ──────────────────────────────────────────

    public function getEmail(): EmailNotificationConfig { return $this->email; }
    public function getSms(): SmsNotificationConfig { return $this->sms; }
    public function getTeams(): TeamsNotificationConfig { return $this->teams; }
    public function getTelegram(): TelegramNotificationConfig { return $this->telegram; }
    public function getJira(): JiraIntegrationConfig { return $this->jira; }

    // ── Social media ──────────────────────────────────────────────────────────

    public function isFacebookEnabled(): bool { return $this->facebookEnabled; }
    public function setFacebookEnabled(bool $v): static { $this->facebookEnabled = $v; return $this; }

    public function isInstagramEnabled(): bool { return $this->instagramEnabled; }
    public function setInstagramEnabled(bool $v): static { $this->instagramEnabled = $v; return $this; }

    public function isLinkedinEnabled(): bool { return $this->linkedinEnabled; }
    public function setLinkedinEnabled(bool $v): static { $this->linkedinEnabled = $v; return $this; }

    public function isPublic(): bool { return $this->isPublic; }
    public function setIsPublic(bool $v): static { $this->isPublic = $v; return $this; }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(?string $slug): static { $this->slug = $slug; return $this; }

    public function generateSlug(string $suffix = ''): string
    {
        $map = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh',
            'з'=>'z','и'=>'i','й'=>'j','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o',
            'п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'kh','ц'=>'ts',
            'ч'=>'ch','ш'=>'sh','щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        ];
        $s = mb_strtolower($this->title);
        $s = strtr($s, $map + array_combine(
            array_map('mb_strtoupper', array_keys($map)),
            array_values($map)
        ));
        $s = preg_replace('/[^a-z0-9\s-]/', '', $s);
        $s = preg_replace('/[\s-]+/', '-', trim($s));
        $s = trim($s, '-') ?: 'project';
        return $suffix ? $s . '-' . $suffix : $s;
    }
}
