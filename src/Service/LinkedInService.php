<?php

namespace App\Service;

use App\Entity\LinkedInConfig;
use App\Repository\LinkedInConfigRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LinkedInService
{
    public function __construct(
        private HttpClientInterface $http,
        private LinkedInConfigRepository $repo,
        private LoggerInterface $logger,
    ) {}

    public function isAvailable(): bool
    {
        $cfg = $this->repo->findConfig();
        return $cfg !== null && $cfg->isEnabled() && (bool) $cfg->getOrganizationId();
    }

    public function post(string $text): bool
    {
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getOrganizationId()) return false;
        return $this->postWithConfig($text, $cfg);
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, bool $projectEnabled): void
    {
        if (!$projectEnabled) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->isPostOnCheckpoint() || !$cfg->getOrganizationId()) return;

        $this->postWithConfig(
            "📊 New project checkpoint added\n\n"
            . "Project: {$projectTitle}\n"
            . "Checkpoint: {$checkpointTitle} — {$date}\n\n"
            . "Tracking progress with MetSci. #ProjectManagement #DataDriven",
            $cfg
        );
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, bool $projectEnabled): void
    {
        if (!$projectEnabled) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->isPostOnAnalysis() || !$cfg->getOrganizationId()) return;

        $text = "🤖 AI analysis complete for \"{$projectTitle}\"\n\n"
              . "Checkpoint: {$checkpointTitle} ({$date})";
        foreach (array_slice($highlights, 0, 2) as $h) {
            $text .= "\n\n▸ {$h['label']}: {$h['text']}";
        }
        $text .= "\n\n#MetSci #AIAnalysis #Innovation";

        $this->postWithConfig($text, $cfg);
    }

    public function postWithConfig(string $text, LinkedInConfig $cfg): bool
    {
        try {
            $response = $this->http->request('POST', 'https://api.linkedin.com/v2/ugcPosts', [
                'json'    => [
                    'author'          => "urn:li:organization:{$cfg->getOrganizationId()}",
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
                    'Authorization'             => 'Bearer ' . $cfg->getAccessToken(),
                    'X-Restli-Protocol-Version' => '2.0.0',
                ],
                'timeout' => 10,
            ]);
            return $response->getStatusCode() === 201;
        } catch (\Throwable $e) {
            $this->logger->warning('LinkedIn post failed: ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }
}
