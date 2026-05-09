<?php

namespace App\Service;

use App\Entity\LinkedInConfig;

class LinkedInService
{
    public function post(string $text, LinkedInConfig $cfg): bool
    {
        $orgId = $cfg->getOrganizationId();
        $token = $cfg->getAccessToken();

        if (!$orgId || !$token) {
            return false;
        }

        $body = json_encode([
            'author'         => "urn:li:organization:{$orgId}",
            'lifecycleState' => 'PUBLISHED',
            'specificContent' => [
                'com.linkedin.ugc.ShareContent' => [
                    'shareCommentary'    => ['text' => $text],
                    'shareMediaCategory' => 'NONE',
                ],
            ],
            'visibility' => [
                'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
            ],
        ]);

        $ch = curl_init('https://api.linkedin.com/v2/ugcPosts');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'X-Restli-Protocol-Version: 2.0.0',
            ],
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code === 201;
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, LinkedInConfig $cfg): void
    {
        $text = "📊 New project checkpoint added\n\n"
              . "Project: {$projectTitle}\n"
              . "Checkpoint: {$checkpointTitle} — {$date}\n\n"
              . "Tracking progress with MetSci. #ProjectManagement #DataDriven";

        $this->post($text, $cfg);
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, LinkedInConfig $cfg): void
    {
        $text = "🤖 AI analysis complete for \"{$projectTitle}\"\n\n"
              . "Checkpoint: {$checkpointTitle} ({$date})";

        foreach (array_slice($highlights, 0, 2) as $h) {
            $text .= "\n\n▸ {$h['label']}: {$h['text']}";
        }

        $text .= "\n\n#MetSci #AIAnalysis #Innovation";

        $this->post($text, $cfg);
    }
}
