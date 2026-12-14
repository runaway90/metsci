<?php

namespace App\Service;

use App\Entity\FacebookConfig;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class FacebookService
{
    private const API_VERSION = 'v19.0';

    public function __construct(private HttpClientInterface $http) {}

    public function post(string $message, FacebookConfig $cfg): bool
    {
        $pageId = $cfg->getPageId();
        try {
            $response = $this->http->request('POST', "https://graph.facebook.com/" . self::API_VERSION . "/{$pageId}/feed", [
                'body'    => http_build_query(['message' => $message, 'access_token' => $cfg->getPageAccessToken()]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            if ($response->getStatusCode() !== 200) {
                return false;
            }
            $data = $response->toArray(false);
            return isset($data['id']);
        } catch (\Throwable) {
            return false;
        }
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
