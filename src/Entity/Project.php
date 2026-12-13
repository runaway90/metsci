<?php

namespace App\Entity;

use App\Attribute\Encrypted;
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

    // Email notifications
    #[ORM\Column]
    private bool $notifyEnabled = false;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $notifyEmails = null;

    #[ORM\Column]
    private bool $notifyOnCheckpoint = true;

    #[ORM\Column]
    private bool $notifyOnAnalysis = true;

    // Email template customisation
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $notifySubjectPrefix = '[MetSci]';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notifyCustomMessage = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notifyCustomFooter = null;

    #[ORM\Column]
    private bool $notifyIncludeProjectInfo = true;

    #[ORM\Column]
    private bool $notifyIncludeManagerInfo = true;

    // Jira integration
    #[ORM\Column]
    private bool $jiraEnabled = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $jiraUrl = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $jiraProjectKey = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $jiraUserEmail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Encrypted]
    private ?string $jiraApiToken = null;

    // SMS notifications
    #[ORM\Column]
    private bool $smsEnabled = false;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $smsPhones = null;

    #[ORM\Column]
    private bool $smsOnCheckpoint = true;

    #[ORM\Column]
    private bool $smsOnAnalysis = true;

    // Microsoft Teams integration
    #[ORM\Column]
    private bool $teamsEnabled = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Encrypted]
    private ?string $teamsWebhookUrl = null;

    #[ORM\Column]
    private bool $teamsNotifyOnCheckpoint = true;

    #[ORM\Column]
    private bool $teamsNotifyOnAnalysis = true;

    // Telegram integration
    #[ORM\Column]
    private bool $telegramEnabled = false;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $telegramChatId = null;

    #[ORM\Column]
    private bool $telegramOnCheckpoint = true;

    #[ORM\Column]
    private bool $telegramOnAnalysis = true;

    // Social media (per-project enable/disable; credentials are global)
    #[ORM\Column]
    private bool $facebookEnabled = false;

    #[ORM\Column]
    private bool $instagramEnabled = false;

    #[ORM\Column]
    private bool $linkedinEnabled = false;

    public function __construct()
    {
        $this->createdAt   = new \DateTimeImmutable();
        $this->values       = new ArrayCollection();
        $this->checkpoints  = new ArrayCollection();
        $this->members      = new ArrayCollection();
        $this->invitations  = new ArrayCollection();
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
    public function setStartDate(?\DateTimeImmutable $startDate): static { $this->startDate = $startDate; return $this; }
    public function getEndDate(): ?\DateTimeImmutable { return $this->endDate; }
    public function setEndDate(?\DateTimeImmutable $endDate): static { $this->endDate = $endDate; return $this; }

    public function getPerValuePrompt(): ?string { return $this->perValuePrompt; }
    public function setPerValuePrompt(?string $p): static { $this->perValuePrompt = $p; return $this; }

    public function getCrossCuttingPrompt(): ?string { return $this->crossCuttingPrompt; }
    public function setCrossCuttingPrompt(?string $p): static { $this->crossCuttingPrompt = $p; return $this; }

    public function getTrendsAnalysis(): ?array { return $this->trendsAnalysis; }
    public function setTrendsAnalysis(?array $a): static { $this->trendsAnalysis = $a; return $this; }

    public function getTrendsAnalyzedAt(): ?\DateTimeImmutable { return $this->trendsAnalyzedAt; }
    public function setTrendsAnalyzedAt(?\DateTimeImmutable $d): static { $this->trendsAnalyzedAt = $d; return $this; }

    public function isNotifyEnabled(): bool { return $this->notifyEnabled; }
    public function setNotifyEnabled(bool $v): static { $this->notifyEnabled = $v; return $this; }

    public function getNotifyEmails(): ?array { return $this->notifyEmails; }
    public function setNotifyEmails(?array $v): static { $this->notifyEmails = $v; return $this; }

    public function isNotifyOnCheckpoint(): bool { return $this->notifyOnCheckpoint; }
    public function setNotifyOnCheckpoint(bool $v): static { $this->notifyOnCheckpoint = $v; return $this; }

    public function isNotifyOnAnalysis(): bool { return $this->notifyOnAnalysis; }
    public function setNotifyOnAnalysis(bool $v): static { $this->notifyOnAnalysis = $v; return $this; }

    public function getNotifySubjectPrefix(): ?string { return $this->notifySubjectPrefix; }
    public function setNotifySubjectPrefix(?string $v): static { $this->notifySubjectPrefix = $v; return $this; }

    public function getNotifyCustomMessage(): ?string { return $this->notifyCustomMessage; }
    public function setNotifyCustomMessage(?string $v): static { $this->notifyCustomMessage = $v; return $this; }

    public function getNotifyCustomFooter(): ?string { return $this->notifyCustomFooter; }
    public function setNotifyCustomFooter(?string $v): static { $this->notifyCustomFooter = $v; return $this; }

    public function isNotifyIncludeProjectInfo(): bool { return $this->notifyIncludeProjectInfo; }
    public function setNotifyIncludeProjectInfo(bool $v): static { $this->notifyIncludeProjectInfo = $v; return $this; }

    public function isNotifyIncludeManagerInfo(): bool { return $this->notifyIncludeManagerInfo; }
    public function setNotifyIncludeManagerInfo(bool $v): static { $this->notifyIncludeManagerInfo = $v; return $this; }

    public function isJiraEnabled(): bool { return $this->jiraEnabled; }
    public function setJiraEnabled(bool $v): static { $this->jiraEnabled = $v; return $this; }

    public function getJiraUrl(): ?string { return $this->jiraUrl; }
    public function setJiraUrl(?string $v): static { $this->jiraUrl = $v; return $this; }

    public function getJiraProjectKey(): ?string { return $this->jiraProjectKey; }
    public function setJiraProjectKey(?string $v): static { $this->jiraProjectKey = $v; return $this; }

    public function getJiraUserEmail(): ?string { return $this->jiraUserEmail; }
    public function setJiraUserEmail(?string $v): static { $this->jiraUserEmail = $v; return $this; }

    public function getJiraApiToken(): ?string { return $this->jiraApiToken; }
    public function setJiraApiToken(?string $v): static { $this->jiraApiToken = $v; return $this; }

    public function isSmsEnabled(): bool { return $this->smsEnabled; }
    public function setSmsEnabled(bool $v): static { $this->smsEnabled = $v; return $this; }

    public function getSmsPhones(): ?array { return $this->smsPhones; }
    public function setSmsPhones(?array $v): static { $this->smsPhones = $v; return $this; }

    public function isSmsOnCheckpoint(): bool { return $this->smsOnCheckpoint; }
    public function setSmsOnCheckpoint(bool $v): static { $this->smsOnCheckpoint = $v; return $this; }

    public function isSmsOnAnalysis(): bool { return $this->smsOnAnalysis; }
    public function setSmsOnAnalysis(bool $v): static { $this->smsOnAnalysis = $v; return $this; }

    public function isTeamsEnabled(): bool { return $this->teamsEnabled; }
    public function setTeamsEnabled(bool $v): static { $this->teamsEnabled = $v; return $this; }

    public function getTeamsWebhookUrl(): ?string { return $this->teamsWebhookUrl; }
    public function setTeamsWebhookUrl(?string $v): static { $this->teamsWebhookUrl = $v; return $this; }

    public function isTeamsNotifyOnCheckpoint(): bool { return $this->teamsNotifyOnCheckpoint; }
    public function setTeamsNotifyOnCheckpoint(bool $v): static { $this->teamsNotifyOnCheckpoint = $v; return $this; }

    public function isTeamsNotifyOnAnalysis(): bool { return $this->teamsNotifyOnAnalysis; }
    public function setTeamsNotifyOnAnalysis(bool $v): static { $this->teamsNotifyOnAnalysis = $v; return $this; }

    public function isTelegramEnabled(): bool { return $this->telegramEnabled; }
    public function setTelegramEnabled(bool $v): static { $this->telegramEnabled = $v; return $this; }

    public function getTelegramChatId(): ?string { return $this->telegramChatId; }
    public function setTelegramChatId(?string $v): static { $this->telegramChatId = $v; return $this; }

    public function isTelegramOnCheckpoint(): bool { return $this->telegramOnCheckpoint; }
    public function setTelegramOnCheckpoint(bool $v): static { $this->telegramOnCheckpoint = $v; return $this; }

    public function isTelegramOnAnalysis(): bool { return $this->telegramOnAnalysis; }
    public function setTelegramOnAnalysis(bool $v): static { $this->telegramOnAnalysis = $v; return $this; }

    public function isFacebookEnabled(): bool { return $this->facebookEnabled; }
    public function setFacebookEnabled(bool $v): static { $this->facebookEnabled = $v; return $this; }

    public function isInstagramEnabled(): bool { return $this->instagramEnabled; }
    public function setInstagramEnabled(bool $v): static { $this->instagramEnabled = $v; return $this; }

    public function isLinkedinEnabled(): bool { return $this->linkedinEnabled; }
    public function setLinkedinEnabled(bool $v): static { $this->linkedinEnabled = $v; return $this; }
}
