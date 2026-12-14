<?php

namespace App\MessageHandler;

use App\Entity\AiAnalysis;
use App\Entity\Checkpoint;
use App\Enum\AiAnalysisStatus;
use App\Enum\AiAnalysisType;
use App\Enum\CheckpointStatus;
use App\Message\AnalyzeCheckpointMessage;
use App\Repository\CheckpointRepository;
use App\Service\ClaudeAnalysisService;
use App\Service\NotificationDispatcher;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class AnalyzeCheckpointHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private ClaudeAnalysisService $claude,
        private NotificationDispatcher $dispatcher,
        private CheckpointRepository $checkpointRepo,
    ) {}

    public function __invoke(AnalyzeCheckpointMessage $message): void
    {
        $checkpoint = $this->em->find(Checkpoint::class, $message->checkpointId);

        if (!$checkpoint) {
            return;
        }

        // Eager-load all checkpoints + metric entries + metrics for the project in one query
        $this->checkpointRepo->loadProjectCheckpointsEager($checkpoint->getProject());

        // Remove previous analyses for this checkpoint
        foreach ($checkpoint->getAnalyses() as $old) {
            $this->em->remove($old);
        }
        $this->em->flush();

        // Create all PROCESSING records up front in one flush
        $perValueJobs = [];
        foreach ($checkpoint->getProject()->getValues() as $value) {
            $analysis = new AiAnalysis();
            $analysis->setCheckpoint($checkpoint);
            $analysis->setType(AiAnalysisType::PerValue->value);
            $analysis->setProjectValue($value);
            $analysis->setStatus(AiAnalysisStatus::Processing->value);
            $this->em->persist($analysis);
            $perValueJobs[] = [$analysis, $value];
        }

        $crossAnalysis = new AiAnalysis();
        $crossAnalysis->setCheckpoint($checkpoint);
        $crossAnalysis->setType(AiAnalysisType::CrossCutting->value);
        $crossAnalysis->setStatus(AiAnalysisStatus::Processing->value);
        $this->em->persist($crossAnalysis);

        $this->em->flush();

        $allAnalyses = array_merge(array_column($perValueJobs, 0), [$crossAnalysis]);

        try {
            // Per-value analyses — flush after each result for resilience
            foreach ($perValueJobs as [$analysis, $value]) {
                try {
                    $result = $this->claude->analyzePerValue($checkpoint, $value);
                    $analysis->setResult($result);
                    $analysis->setStatus(AiAnalysisStatus::Done->value);
                    $analysis->setCompletedAt(new \DateTimeImmutable());
                } catch (\Throwable $e) {
                    $analysis->setStatus(AiAnalysisStatus::Failed->value);
                    $analysis->setErrorMessage($e->getMessage());
                }
                $this->em->flush();
            }

            // Cross-cutting analysis
            try {
                $result = $this->claude->analyzeCrossCutting($checkpoint);
                $crossAnalysis->setResult($result);
                $crossAnalysis->setStatus(AiAnalysisStatus::Done->value);
                $crossAnalysis->setCompletedAt(new \DateTimeImmutable());
            } catch (\Throwable $e) {
                $crossAnalysis->setStatus(AiAnalysisStatus::Failed->value);
                $crossAnalysis->setErrorMessage($e->getMessage());
            }

            $checkpoint->setStatus(CheckpointStatus::Done->value);
            $this->em->flush();

            $highlights = [];
            foreach ($checkpoint->getAnalyses() as $a) {
                if ($a->getStatus() === AiAnalysisStatus::Done->value && $a->getResult()) {
                    foreach ($a->getResult() as $key => $text) {
                        $highlights[] = ['label' => ucwords(str_replace('_', ' ', $key)), 'text' => $text];
                        if (count($highlights) >= 3) break 2;
                    }
                }
            }

            $this->dispatcher->notifyAnalysisDone($checkpoint, $highlights);
        } catch (\Throwable $e) {
            foreach ($allAnalyses as $a) {
                if ($a->getStatus() === AiAnalysisStatus::Processing->value) {
                    $a->setStatus(AiAnalysisStatus::Failed->value);
                    $a->setErrorMessage('Handler interrupted: ' . get_class($e));
                }
            }
            try { $this->em->flush(); } catch (\Throwable) {}
            throw $e;
        }
    }
}
