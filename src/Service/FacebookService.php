<?php

namespace App\Service;

use App\Entity\FacebookConfig;
use App\Repository\FacebookConfigRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class FacebookService
{
    private const API_VERSION = 'v19.0';

    public function __construct(
        private HttpClientInterface $http,
        private FacebookConfigRepository $repo,
        private LoggerInterface $logger,
    ) {}

    public function isAvailable(): bool
    {
        $cfg = $this->repo->findConfig();
        return $cfg !== null && $cfg->isEnabled() && (bool) $cfg->getPageId();
    }

    public function post(string $message): bool
    {
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getPageId()) return false;
        return $this->postWithConfig($message, $cfg);
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, bool $projectEnabled): void
    {
        if (!$projectEnabled) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->isPostOnCheckpoint() || !$cfg->getPageId()) return;

        $this->postWithConfig(
            "📊 New checkpoint added to \"{$projectTitle}\"\n"
            . "Checkpoint: {$checkpointTitle} — {$date}\n\n"
            . "#MetSci #ProjectManagement",
            $cfg
        );
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, bool $projectEnabled): void
    {
        if (!$projectEnabled) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->isPostOnAnalysis() || !$cfg->getPageId()) return;

        $message = "🤖 AI analysis complete for \"{$projectTitle}\"\n"
                 . "Checkpoint: {$checkpointTitle} ({$date})";
        foreach (array_slice($highlights, 0, 2) as $h) {
            $message .= "\n\n{$h['label']}: {$h['text']}";
        }
        $message .= "\n\n#MetSci #AIAnalysis";

        $this->postWithConfig($message, $cfg);
    }

    public function postWithConfig(string $message, FacebookConfig $cfg): bool
    {
        try {
            $response = $this->http->request('POST', "https://graph.facebook.com/" . self::API_VERSION . "/{$cfg->getPageId()}/feed", [
                'body'    => http_build_query(['message' => $message, 'access_token' => $cfg->getPageAccessToken()]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            if ($response->getStatusCode() !== 200) return false;
            $data = $response->toArray(false);
            return isset($data['id']);
        } catch (\Throwable $e) {
            $this->logger->warning('Facebook post failed: ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }
}
