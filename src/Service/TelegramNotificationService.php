<?php

namespace App\Service;

use App\Entity\Embeddable\TelegramNotificationConfig;
use App\Entity\TelegramConfig;
use App\Repository\TelegramConfigRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TelegramNotificationService
{
    public function __construct(
        private HttpClientInterface $http,
        private TelegramConfigRepository $repo,
        private LoggerInterface $logger,
    ) {}

    public function send(string $chatId, string $text, TelegramConfig $cfg): bool
    {
        $token = $cfg->getBotToken();
        try {
            $response = $this->http->request('POST', "https://api.telegram.org/bot{$token}/sendMessage", [
                'json'    => ['chat_id' => $chatId, 'text' => $text, 'parse_mode' => 'HTML'],
                'timeout' => 8,
            ]);
            $data = $response->toArray(false);
            return ($data['ok'] ?? false) === true;
        } catch (\Throwable $e) {
            $this->logger->warning('Telegram send failed: ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, TelegramNotificationConfig $projectConfig): void
    {
        if (!$projectConfig->isEnabled() || !$projectConfig->isOnCheckpoint() || !$projectConfig->getChatId()) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getBotToken()) return;

        $text = "<b>MetSci — New Checkpoint</b>\n"
              . "Project: <b>" . htmlspecialchars($projectTitle) . "</b>\n"
              . "Checkpoint: " . htmlspecialchars($checkpointTitle) . "\n"
              . "Date: " . $date;

        $this->send($projectConfig->getChatId(), $text, $cfg);
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, TelegramNotificationConfig $projectConfig): void
    {
        if (!$projectConfig->isEnabled() || !$projectConfig->isOnAnalysis() || !$projectConfig->getChatId()) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getBotToken()) return;

        $text = "<b>MetSci — AI Analysis Complete</b>\n"
              . "Project: <b>" . htmlspecialchars($projectTitle) . "</b>\n"
              . "Checkpoint: " . htmlspecialchars($checkpointTitle) . " (" . $date . ")";

        foreach (array_slice($highlights, 0, 3) as $h) {
            $text .= "\n\n<b>" . htmlspecialchars($h['label']) . "</b>\n" . htmlspecialchars((string) $h['text']);
        }

        $this->send($projectConfig->getChatId(), $text, $cfg);
    }
}
