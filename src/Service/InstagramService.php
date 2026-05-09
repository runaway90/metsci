<?php

namespace App\Service;

use App\Entity\InstagramConfig;

class InstagramService
{
    private const API_VERSION = 'v19.0';

    /**
     * Two-step Instagram Graph API publish:
     * 1. Create media container
     * 2. Publish container
     */
    public function post(string $caption, InstagramConfig $cfg): bool
    {
        $igUserId   = $cfg->getIgUserId();
        $token      = $cfg->getPageAccessToken();
        $imageUrl   = $cfg->getDefaultImageUrl();

        if (!$igUserId || !$token || !$imageUrl) {
            return false;
        }

        $base = "https://graph.facebook.com/" . self::API_VERSION;

        // Step 1: create container
        $ch = curl_init("{$base}/{$igUserId}/media");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'caption'      => $caption,
                'image_url'    => $imageUrl,
                'access_token' => $token,
            ]),
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !$response) {
            return false;
        }
        $data        = json_decode($response, true);
        $containerId = $data['id'] ?? null;
        if (!$containerId) {
            return false;
        }

        // Step 2: publish
        $ch = curl_init("{$base}/{$igUserId}/media_publish");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'creation_id'  => $containerId,
                'access_token' => $token,
            ]),
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);
        return $code === 200 && isset($data['id']);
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
