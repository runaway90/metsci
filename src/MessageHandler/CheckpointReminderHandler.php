<?php

namespace App\MessageHandler;

use App\Entity\SmtpConfig;
use App\Message\CheckpointReminderMessage;
use App\Repository\ProjectRepository;
use App\Repository\SmtpConfigRepository;
use App\Service\SmtpMailer;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class CheckpointReminderHandler
{
    private const DAYS_THRESHOLD = 7;

    public function __construct(
        private ProjectRepository  $projectRepo,
        private SmtpConfigRepository $smtpConfigRepo,
        private SmtpMailer         $mailer,
    ) {}

    public function __invoke(CheckpointReminderMessage $message): void
    {
        $smtp = $this->smtpConfigRepo->findConfig();
        if (!$smtp || !$smtp->isEnabled()) {
            return;
        }

        $threshold = new \DateTimeImmutable(sprintf('-%d days', self::DAYS_THRESHOLD));
        $projects  = $this->projectRepo->findAllActiveWithManagers();

        foreach ($projects as $project) {
            $checkpoints = $project->getCheckpoints()->toArray();
            if (empty($checkpoints)) {
                $lastDate = $project->getCreatedAt();
            } else {
                usort($checkpoints, fn($a, $b) => $b->getDate() <=> $a->getDate());
                $lastDate = $checkpoints[0]->getDate();
            }

            if ($lastDate > $threshold) {
                continue;
            }

            $daysSince = (int) $lastDate->diff(new \DateTimeImmutable())->days;
            $manager   = $project->getManager();

            if (!$project->getEmail()->isEnabled()) {
                continue;
            }

            $emails = array_filter(array_merge(
                [$manager->getEmail()],
                $project->getEmail()->getEmails() ?? []
            ));

            $subject = sprintf('[MetSci] Reminder: add a checkpoint to "%s"', $project->getTitle());
            $html    = $this->buildHtml($project->getTitle(), $daysSince, $manager->getFullName());

            foreach (array_unique($emails) as $email) {
                try {
                    $this->mailer->send($smtp, $email, $subject, $html);
                } catch (\Throwable) {
                    // skip failed recipients
                }
            }
        }
    }

    private function buildHtml(string $projectTitle, int $daysSince, string $managerName): string
    {
        return sprintf(
            '<p>Hi %s,</p>
<p>It has been <strong>%d days</strong> since the last checkpoint was added to the project <strong>%s</strong>.</p>
<p>Keeping regular checkpoints helps track progress and enables better AI analysis. Consider adding a new checkpoint today.</p>
<p>— MetSci</p>',
            htmlspecialchars($managerName),
            $daysSince,
            htmlspecialchars($projectTitle)
        );
    }
}
