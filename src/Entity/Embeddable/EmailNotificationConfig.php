<?php

namespace App\Entity\Embeddable;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
class EmailNotificationConfig
{
    #[ORM\Column(options: ['default' => false])]
    private bool $enabled = false;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $emails = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $onCheckpoint = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $onAnalysis = true;

    #[ORM\Column(length: 100, nullable: true, options: ['default' => '[MetSci]'])]
    private ?string $subjectPrefix = '[MetSci]';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $customMessage = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $customFooter = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $includeProjectInfo = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $includeManagerInfo = true;

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $v): static { $this->enabled = $v; return $this; }

    public function getEmails(): ?array { return $this->emails; }
    public function setEmails(?array $v): static { $this->emails = $v; return $this; }

    public function isOnCheckpoint(): bool { return $this->onCheckpoint; }
    public function setOnCheckpoint(bool $v): static { $this->onCheckpoint = $v; return $this; }

    public function isOnAnalysis(): bool { return $this->onAnalysis; }
    public function setOnAnalysis(bool $v): static { $this->onAnalysis = $v; return $this; }

    public function getSubjectPrefix(): ?string { return $this->subjectPrefix; }
    public function setSubjectPrefix(?string $v): static { $this->subjectPrefix = $v; return $this; }

    public function getCustomMessage(): ?string { return $this->customMessage; }
    public function setCustomMessage(?string $v): static { $this->customMessage = $v; return $this; }

    public function getCustomFooter(): ?string { return $this->customFooter; }
    public function setCustomFooter(?string $v): static { $this->customFooter = $v; return $this; }

    public function isIncludeProjectInfo(): bool { return $this->includeProjectInfo; }
    public function setIncludeProjectInfo(bool $v): static { $this->includeProjectInfo = $v; return $this; }

    public function isIncludeManagerInfo(): bool { return $this->includeManagerInfo; }
    public function setIncludeManagerInfo(bool $v): static { $this->includeManagerInfo = $v; return $this; }
}
