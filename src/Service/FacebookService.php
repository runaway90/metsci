<?php

namespace App\Service;

use App\Entity\FacebookConfig;

class FacebookService
{
    private const API_VERSION = 'v19.0';

    public function post(string $message, FacebookConfig $cfg): bool
    {
        $pageId = $cfg->getPageId();
        $url    = "https://graph.facebook.com/" . self::API_VERSION . "/{$pageId}/feed";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'message'      => $message,
                'access_token' => $cfg->getPageAccessToken(),
            ]),
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !$response) {
            return false;
        }
        $data = json_decode($response, true);
        return isset($data['id']);
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, FacebookConfig $cfg): void
    {
        $message = "📊 New checkpoint added to \"{$projectTitle}\"\n"
                 . "Checkpoint: {$checkpointTitle} — {$date}\n\n"
                 . "#MetSci #ProjectManagement";

        $this->post($message, $cfg);
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, FacebookConfig $cfg): void
    {
        $message = "🤖 AI analysis complete for \"{$projectTitle}\"\n"
                 . "Checkpoint: {$checkpointTitle} ({$date})";

        foreach (array_slice($highlights, 0, 2) as $h) {
            $message .= "\n\n{$h['label']}: {$h['text']}";
        }

        $message .= "\n\n#MetSci #AIAnalysis";

        $this->post($message, $cfg);
    }
}
