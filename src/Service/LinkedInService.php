<?php

namespace App\Service;

use App\Entity\LinkedInConfig;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LinkedInService
{
    public function __construct(private HttpClientInterface $http) {}

    public function post(string $text, LinkedInConfig $cfg): bool
    {
        $orgId = $cfg->getOrganizationId();
        $token = $cfg->getAccessToken();

        if (!$orgId || !$token) {
            return false;
        }

        try {
            $response = $this->http->request('POST', 'https://api.linkedin.com/v2/ugcPosts', [
                'json'    => [
                    'author'          => "urn:li:organization:{$orgId}",
                    'lifecycleState'  => 'PUBLISHED',
                    'specificContent' => [
                        'com.linkedin.ugc.ShareContent' => [
                            'shareCommentary'    => ['text' => $text],
                            'shareMediaCategory' => 'NONE',
                        ],
                    ],
                    'visibility' => [
                        'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
                    ],
                ],
                'headers' => [
                    'Authorization'              => 'Bearer ' . $token,
                    'X-Restli-Protocol-Version'  => '2.0.0',
                ],
                'timeout' => 10,
            ]);
            return $response->getStatusCode() === 201;
        } catch (\Throwable) {
            return false;
        }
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
