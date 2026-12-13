<?php

namespace App\MessageHandler;

use App\Entity\AiAnalysis;
use App\Entity\Checkpoint;
use App\Message\AnalyzeCheckpointMessage;
use App\Repository\FacebookConfigRepository;
use App\Repository\InstagramConfigRepository;
use App\Repository\LinkedInConfigRepository;
use App\Repository\SmsConfigRepository;
use App\Repository\TelegramConfigRepository;
use App\Service\ClaudeAnalysisService;
use App\Service\FacebookService;
use App\Service\InstagramService;
use App\Service\LinkedInService;
use App\Service\SmsNotificationService;
use App\Service\TeamsNotificationService;
use App\Service\TelegramNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class AnalyzeCheckpointHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClaudeAnalysisService $claude,
        private TeamsNotificationService $teams,
        private SmsNotificationService $sms,
        private SmsConfigRepository $smsRepo,
        private TelegramNotificationService $telegram,
        private TelegramConfigRepository $telegramRepo,
        private FacebookService $facebook,
        private FacebookConfigRepository $facebookRepo,
        private InstagramService $instagram,
        private InstagramConfigRepository $instagramRepo,
        private LinkedInService $linkedin,
        private LinkedInConfigRepository $linkedinRepo,
    ) {}

    public function __invoke(AnalyzeCheckpointMessage $message): void
    {
        $checkpoint = $this->em->find(Checkpoint::class, $message->checkpointId);

        if (!$checkpoint) {
            return;
        }

        // Remove previous analyses for this checkpoint
        foreach ($checkpoint->getAnalyses() as $old) {
            $this->em->remove($old);
        }
        $this->em->flush();

        // Per-value analyses
        foreach ($checkpoint->getProject()->getValues() as $value) {
            $analysis = new AiAnalysis();
            $analysis->setCheckpoint($checkpoint);
            $analysis->setType(AiAnalysis::TYPE_PER_VALUE);
            $analysis->setProjectValue($value);
            $analysis->setStatus(AiAnalysis::STATUS_PROCESSING);
            $this->em->persist($analysis);
            $this->em->flush();

            try {
                $result = $this->claude->analyzePerValue($checkpoint, $value);
                $analysis->setResult($result);
                $analysis->setStatus(AiAnalysis::STATUS_DONE);
                $analysis->setCompletedAt(new \DateTimeImmutable());
            } catch (\Throwable $e) {
                $analysis->setStatus(AiAnalysis::STATUS_FAILED);
                $analysis->setErrorMessage($e->getMessage());
            }

            $this->em->flush();
        }

        // Cross-cutting analysis
        $crossAnalysis = new AiAnalysis();
        $crossAnalysis->setCheckpoint($checkpoint);
        $crossAnalysis->setType(AiAnalysis::TYPE_CROSS_CUTTING);
        $crossAnalysis->setStatus(AiAnalysis::STATUS_PROCESSING);
        $this->em->persist($crossAnalysis);
        $this->em->flush();

        try {
            $result = $this->claude->analyzeCrossCutting($checkpoint);
            $crossAnalysis->setResult($result);
            $crossAnalysis->setStatus(AiAnalysis::STATUS_DONE);
            $crossAnalysis->setCompletedAt(new \DateTimeImmutable());
        } catch (\Throwable $e) {
            $crossAnalysis->setStatus(AiAnalysis::STATUS_FAILED);
            $crossAnalysis->setErrorMessage($e->getMessage());
        }

        $this->em->flush();

        $checkpoint->setStatus('done');
        $this->em->flush();

        $project = $checkpoint->getProject();

        if ($project->getSms()->isEnabled() && $project->getSms()->isOnAnalysis() && $project->getSms()->getPhones()) {
            $smsCfg = $this->smsRepo->findConfig();
            if ($smsCfg && $smsCfg->isEnabled() && $smsCfg->getTwilioSid()) {
                $this->sms->notifyAnalysisDone(
                    $project->getTitle(),
                    $checkpoint->getTitle(),
                    $project->getSms()->getPhones(),
                    $smsCfg
                );
            }
        }

        // Collect highlights for rich notifications
        $highlights = [];
        foreach ($checkpoint->getAnalyses() as $a) {
            if ($a->getStatus() === AiAnalysis::STATUS_DONE && $a->getResult()) {
                foreach ($a->getResult() as $key => $text) {
                    $highlights[] = ['label' => ucwords(str_replace('_', ' ', $key)), 'text' => $text];
                    if (count($highlights) >= 3) break 2;
                }
            }
        }

        if ($project->getTeams()->isEnabled() && $project->getTeams()->isNotifyOnAnalysis() && $project->getTeams()->getWebhookUrl()) {
            $this->teams->notifyAnalysisDone(
                $project->getTitle(),
                $checkpoint->getTitle(),
                $checkpoint->getDate()->format('d M Y'),
                $highlights,
                $project->getTeams()->getWebhookUrl()
            );
        }

        if ($project->getTelegram()->isEnabled() && $project->getTelegram()->isOnAnalysis() && $project->getTelegram()->getChatId()) {
            $telegramCfg = $this->telegramRepo->findConfig();
            if ($telegramCfg && $telegramCfg->isEnabled() && $telegramCfg->getBotToken()) {
                $this->telegram->notifyAnalysisDone(
                    $project->getTitle(),
                    $checkpoint->getTitle(),
                    $checkpoint->getDate()->format('d M Y'),
                    $highlights,
                    $project->getTelegram()->getChatId(),
                    $telegramCfg
                );
            }
        }

        if ($project->isFacebookEnabled()) {
            $fbCfg = $this->facebookRepo->findConfig();
            if ($fbCfg && $fbCfg->isEnabled() && $fbCfg->isPostOnAnalysis() && $fbCfg->getPageId()) {
                $this->facebook->notifyAnalysisDone(
                    $project->getTitle(),
                    $checkpoint->getTitle(),
                    $checkpoint->getDate()->format('d M Y'),
                    $highlights,
                    $fbCfg
                );
            }
        }

        if ($project->isInstagramEnabled()) {
            $igCfg = $this->instagramRepo->findConfig();
            if ($igCfg && $igCfg->isEnabled() && $igCfg->isPostOnAnalysis() && $igCfg->getIgUserId()) {
                $this->instagram->notifyAnalysisDone(
                    $project->getTitle(),
                    $checkpoint->getTitle(),
                    $checkpoint->getDate()->format('d M Y'),
                    $highlights,
                    $igCfg
                );
            }
        }

        if ($project->isLinkedinEnabled()) {
            $liCfg = $this->linkedinRepo->findConfig();
            if ($liCfg && $liCfg->isEnabled() && $liCfg->isPostOnAnalysis() && $liCfg->getOrganizationId()) {
                $this->linkedin->notifyAnalysisDone(
                    $project->getTitle(),
                    $checkpoint->getTitle(),
                    $checkpoint->getDate()->format('d M Y'),
                    $highlights,
                    $liCfg
                );
            }
        }
    }
}
