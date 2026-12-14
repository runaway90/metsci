<?php

namespace App\Service;

use App\Entity\InstagramConfig;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class InstagramService
{
    private const API_VERSION = 'v19.0';

    public function __construct(private HttpClientInterface $http) {}

    /**
     * Two-step Instagram Graph API publish:
     * 1. Create media container
     * 2. Publish container
     */
    public function post(string $caption, InstagramConfig $cfg): bool
    {
        $igUserId = $cfg->getIgUserId();
        $token    = $cfg->getPageAccessToken();
        $imageUrl = $cfg->getDefaultImageUrl();

        if (!$igUserId || !$token || !$imageUrl) {
            return false;
        }

        $base = "https://graph.facebook.com/" . self::API_VERSION;

        try {
            // Step 1: create container
            $response = $this->http->request('POST', "{$base}/{$igUserId}/media", [
                'body'    => http_build_query(['caption' => $caption, 'image_url' => $imageUrl, 'access_token' => $token]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            if ($response->getStatusCode() !== 200) {
                return false;
            }
            $containerId = $response->toArray(false)['id'] ?? null;
            if (!$containerId) {
                return false;
            }

            // Step 2: publish
            $response = $this->http->request('POST', "{$base}/{$igUserId}/media_publish", [
                'body'    => http_build_query(['creation_id' => $containerId, 'access_token' => $token]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            $data = $response->toArray(false);
            return $response->getStatusCode() === 200 && isset($data['id']);
        } catch (\Throwable) {
            return false;
        }
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, InstagramConfig $cfg): void
    {
        $caption = "📊 New checkpoint added!\n\n"
                 . "Project: {$projectTitle}\n"
                 . "Checkpoint: {$checkpointTitle}\n"
                 . "Date: {$date}\n\n"
                 . "#MetSci #ProjectManagement #DataDriven";

        $this->post($caption, $cfg);
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, InstagramConfig $cfg): void
    {
        $caption = "🤖 AI analysis complete!\n\n"
                 . "Project: {$projectTitle}\n"
                 . "Checkpoint: {$checkpointTitle} ({$date})";

        foreach (array_slice($highlights, 0, 2) as $h) {
            $caption .= "\n\n{$h['label']}: {$h['text']}";
        }

        $caption .= "\n\n#MetSci #AIAnalysis #DataScience";

        $this->post($caption, $cfg);
    }
}
