<?php

namespace App\Service;

use App\Entity\InstagramConfig;
use App\Repository\InstagramConfigRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class InstagramService
{
    private const API_VERSION = 'v19.0';

    public function __construct(
        private HttpClientInterface $http,
        private InstagramConfigRepository $repo,
        private LoggerInterface $logger,
    ) {}

    public function isAvailable(): bool
    {
        $cfg = $this->repo->findConfig();
        return $cfg !== null && $cfg->isEnabled() && (bool) $cfg->getIgUserId();
    }

    public function post(string $caption): bool
    {
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getIgUserId()) return false;
        return $this->postWithConfig($caption, $cfg);
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, bool $projectEnabled): void
    {
        if (!$projectEnabled) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->isPostOnCheckpoint() || !$cfg->getIgUserId()) return;

        $this->postWithConfig(
            "📊 New checkpoint added!\n\n"
            . "Project: {$projectTitle}\n"
            . "Checkpoint: {$checkpointTitle}\n"
            . "Date: {$date}\n\n"
            . "#MetSci #ProjectManagement #DataDriven",
            $cfg
        );
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, bool $projectEnabled): void
    {
        if (!$projectEnabled) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->isPostOnAnalysis() || !$cfg->getIgUserId()) return;

        $caption = "🤖 AI analysis complete!\n\n"
                 . "Project: {$projectTitle}\n"
                 . "Checkpoint: {$checkpointTitle} ({$date})";
        foreach (array_slice($highlights, 0, 2) as $h) {
            $caption .= "\n\n{$h['label']}: {$h['text']}";
        }
        $caption .= "\n\n#MetSci #AIAnalysis #DataScience";

        $this->postWithConfig($caption, $cfg);
    }

    /**
     * Two-step Instagram Graph API publish:
     * 1. Create media container
     * 2. Publish container
     */
    public function postWithConfig(string $caption, InstagramConfig $cfg): bool
    {
        $igUserId = $cfg->getIgUserId();
        $token    = $cfg->getPageAccessToken();
        $imageUrl = $cfg->getDefaultImageUrl();

        if (!$imageUrl) return false;

        $base = "https://graph.facebook.com/" . self::API_VERSION;

        try {
            $response = $this->http->request('POST', "{$base}/{$igUserId}/media", [
                'body'    => http_build_query(['caption' => $caption, 'image_url' => $imageUrl, 'access_token' => $token]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            if ($response->getStatusCode() !== 200) return false;
            $containerId = $response->toArray(false)['id'] ?? null;
            if (!$containerId) return false;

            $response = $this->http->request('POST', "{$base}/{$igUserId}/media_publish", [
                'body'    => http_build_query(['creation_id' => $containerId, 'access_token' => $token]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            $data = $response->toArray(false);
            return $response->getStatusCode() === 200 && isset($data['id']);
        } catch (\Throwable $e) {
            $this->logger->warning('Instagram post failed: ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }
}
