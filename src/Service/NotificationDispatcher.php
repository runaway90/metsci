<?php

namespace App\Service;

use App\Entity\Checkpoint;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class NotificationDispatcher
{
    public function __construct(
        private SmsNotificationService      $sms,
        private TeamsNotificationService    $teams,
        private TelegramNotificationService $telegram,
        private FacebookService             $facebook,
        private InstagramService            $instagram,
        private LinkedInService             $linkedin,
        private WebhookDispatcher           $webhooks,
        private UrlGeneratorInterface       $urlGenerator,
    ) {}

    public function notifyCheckpointCreated(Checkpoint $checkpoint): void
    {
        $project = $checkpoint->getProject();
        $date    = $checkpoint->getDate()->format('d M Y');

        $this->sms->notifyCheckpointCreated($project->getTitle(), $checkpoint->getTitle(), $date, $project->getSms());

        if ($project->getTeams()->isEnabled() && $project->getTeams()->isNotifyOnCheckpoint() && $project->getTeams()->getWebhookUrl()) {
            $url = $this->urlGenerator->generate(
                'checkpoint_show', ['id' => $checkpoint->getId()], UrlGeneratorInterface::ABSOLUTE_URL
            );
            $this->teams->notifyCheckpointCreated(
                $project->getTitle(), $checkpoint->getTitle(), $date,
                $url, $project->getTeams()->getWebhookUrl()
            );
        }

        $this->telegram->notifyCheckpointCreated($project->getTitle(), $checkpoint->getTitle(), $date, $project->getTelegram());
        $this->facebook->notifyCheckpointCreated($project->getTitle(), $checkpoint->getTitle(), $date, $project->isFacebookEnabled());
        $this->instagram->notifyCheckpointCreated($project->getTitle(), $checkpoint->getTitle(), $date, $project->isInstagramEnabled());
        $this->linkedin->notifyCheckpointCreated($project->getTitle(), $checkpoint->getTitle(), $date, $project->isLinkedinEnabled());
        $this->webhooks->dispatchCheckpointCreated($checkpoint);
    }

    /** @param array<array{label: string, text: string}> $highlights */
    public function notifyAnalysisDone(Checkpoint $checkpoint, array $highlights = []): void
    {
        $project = $checkpoint->getProject();
        $date    = $checkpoint->getDate()->format('d M Y');

        $this->sms->notifyAnalysisDone($project->getTitle(), $checkpoint->getTitle(), $project->getSms());

        if ($project->getTeams()->isEnabled() && $project->getTeams()->isNotifyOnAnalysis() && $project->getTeams()->getWebhookUrl()) {
            $this->teams->notifyAnalysisDone(
                $project->getTitle(), $checkpoint->getTitle(), $date,
                $highlights, $project->getTeams()->getWebhookUrl()
            );
        }

        $this->telegram->notifyAnalysisDone($project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $project->getTelegram());
        $this->facebook->notifyAnalysisDone($project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $project->isFacebookEnabled());
        $this->instagram->notifyAnalysisDone($project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $project->isInstagramEnabled());
        $this->linkedin->notifyAnalysisDone($project->getTitle(), $checkpoint->getTitle(), $date, $highlights, $project->isLinkedinEnabled());
        $this->webhooks->dispatchAnalysisDone($checkpoint);
    }
}
