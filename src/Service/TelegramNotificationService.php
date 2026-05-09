<?php

namespace App\Service;

use App\Entity\TelegramConfig;

class TelegramNotificationService
{
    public function send(string $chatId, string $text, TelegramConfig $cfg): bool
    {
        $token = $cfg->getBotToken();
        $url   = "https://api.telegram.org/bot{$token}/sendMessage";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode([
                'chat_id'    => $chatId,
                'text'       => $text,
                'parse_mode' => 'HTML',
            ]),
            CURLOPT_TIMEOUT        => 8,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        if (!$response) {
            return false;
        }
        $data = json_decode($response, true);
        return ($data['ok'] ?? false) === true;
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, string $chatId, TelegramConfig $cfg): void
    {
        $text = "<b>MetSci — New Checkpoint</b>\n"
              . "Project: <b>" . htmlspecialchars($projectTitle) . "</b>\n"
              . "Checkpoint: " . htmlspecialchars($checkpointTitle) . "\n"
              . "Date: " . $date;

        $this->send($chatId, $text, $cfg);
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, string $chatId, TelegramConfig $cfg): void
    {
        $text = "<b>MetSci — AI Analysis Complete</b>\n"
              . "Project: <b>" . htmlspecialchars($projectTitle) . "</b>\n"
              . "Checkpoint: " . htmlspecialchars($checkpointTitle) . " (" . $date . ")";

        foreach (array_slice($highlights, 0, 3) as $h) {
            $text .= "\n\n<b>" . htmlspecialchars($h['label']) . "</b>\n" . htmlspecialchars((string) $h['text']);
        }

        $this->send($chatId, $text, $cfg);
    }
}
