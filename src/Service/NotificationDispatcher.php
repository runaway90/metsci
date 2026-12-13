<?php

namespace App\Service;

use App\Entity\Checkpoint;
use App\Repository\FacebookConfigRepository;
use App\Repository\InstagramConfigRepository;
use App\Repository\LinkedInConfigRepository;
use App\Repository\SmsConfigRepository;
use App\Repository\TelegramConfigRepository;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class NotificationDispatcher
{
    public function __construct(
        private SmsNotificationService      $sms,
        private SmsConfigRepository         $smsRepo,
        private TeamsNotificationService    $teams,
        private TelegramNotificationService $telegram,
        private TelegramConfigRepository    $telegramRepo,
        private FacebookService             $facebook,
        private FacebookConfigRepository    $facebookRepo,
        private InstagramService            $instagram,
        private InstagramConfigRepository   $instagramRepo,
        private LinkedInService             $linkedin,
        private LinkedInConfigRepository    $linkedinRepo,
        private UrlGeneratorInterface       $urlGenerator,
    ) {}

    public function notifyCheckpointCreated(Checkpoint $checkpoint): void
    {
        $project = $checkpoint->getProject();
        $date    = $checkpoint->getDate()->format('d M Y');

        if ($project->getSms()->isEnabled() && $project->getSms()->isOnCheckpoint() && $project->getSms()->getPhones()) {
            $cfg = $this->smsRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->getTwilioSid()) {
                $this->sms->notifyCheckpointCreated(
                    $project->getTitle(), $checkpoint->getTitle(), $date,
                    $project->getSms()->getPhones(), $cfg
                );
            }
        }

        if ($project->getTeams()->isEnabled() && $project->getTeams()->isNotifyOnCheckpoint() && $project->getTeams()->getWebhookUrl()) {
            $url = $this->urlGenerator->generate(
                'checkpoint_show', ['id' => $checkpoint->getId()], UrlGeneratorInterface::ABSOLUTE_URL
            );
            $this->teams->notifyCheckpointCreated(
                $project->getTitle(), $checkpoint->getTitle(), $date,
                $url, $project->getTeams()->getWebhookUrl()
            );
        }

        if ($project->getTelegram()->isEnabled() && $project->getTelegram()->isOnCheckpoint() && $project->getTelegram()->getChatId()) {
            $cfg = $this->telegramRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->getBotToken()) {
                $this->telegram->notifyCheckpointCreated(
                    $project->getTitle(), $checkpoint->getTitle(), $date,
                    $project->getTelegram()->getChatId(), $cfg
                );
            }
        }

        if ($project->isFacebookEnabled()) {
            $cfg = $this->facebookRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->isPostOnCheckpoint() && $cfg->getPageId()) {
                $this->facebook->notifyCheckpointCreated(
                    $project->getTitle(), $checkpoint->getTitle(), $date, $cfg
                );
            }
        }

        if ($project->isInstagramEnabled()) {
            $cfg = $this->instagramRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->isPostOnCheckpoint() && $cfg->getIgUserId()) {
                $this->instagram->notifyCheckpointCreated(
                    $project->getTitle(), $checkpoint->getTitle(), $date, $cfg
                );
            }
        }

        if ($project->isLinkedinEnabled()) {
            $cfg = $this->linkedinRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->isPostOnCheckpoint() && $cfg->getOrganizationId()) {
                $this->linkedin->notifyCheckpointCreated(
                    $project->getTitle(), $checkpoint->getTitle(), $date, $cfg
                );
            }
        }
    }

    /** @param array<array{label: string, text: string}> $highlights */
    public function notifyAnalysisDone(Checkpoint $checkpoint, array $highlights = []): void
    {
        $project = $checkpoint->getProject();
        $date    = $checkpoint->getDate()->format('d M Y');

        if ($project->getSms()->isEnabled() && $project->getSms()->isOnAnalysis() && $project->getSms()->getPhones()) {
            $cfg = $this->smsRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->getTwilioSid()) {
                $this->sms->notifyAnalysisDone(
                    $project->getTitle(), $checkpoint->getTitle(),
                    $project->getSms()->getPhones(), $cfg
                );
            }
        }

        if ($project->getTeams()->isEnabled() && $project->getTeams()->isNotifyOnAnalysis() && $project->getTeams()->getWebhookUrl()) {
            $this->teams->notifyAnalysisDone(
                $project->getTitle(), $checkpoint->getTitle(), $date,
                $highlights, $project->getTeams()->getWebhookUrl()
            );
        }

        if ($project->getTelegram()->isEnabled() && $project->getTelegram()->isOnAnalysis() && $project->getTelegram()->getChatId()) {
            $cfg = $this->telegramRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->getBotToken()) {
                $this->telegram->notifyAnalysisDone(
                    $project->getTitle(), $checkpoint->getTitle(), $date,
                    $highlights, $project->getTelegram()->getChatId(), $cfg
                );
            }
        }

        if ($project->isFacebookEnabled()) {
            $cfg = $this->facebookRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->isPostOnAnalysis() && $cfg->getPageId()) {
                $this->facebook->notifyAnalysisDone(
                    $project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $cfg
                );
            }
        }

        if ($project->isInstagramEnabled()) {
            $cfg = $this->instagramRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->isPostOnAnalysis() && $cfg->getIgUserId()) {
                $this->instagram->notifyAnalysisDone(
                    $project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $cfg
                );
            }
        }

        if ($project->isLinkedinEnabled()) {
            $cfg = $this->linkedinRepo->findConfig();
            if ($cfg?->isEnabled() && $cfg->isPostOnAnalysis() && $cfg->getOrganizationId()) {
                $this->linkedin->notifyAnalysisDone(
                    $project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $cfg
                );
            }
        }
    }
}
