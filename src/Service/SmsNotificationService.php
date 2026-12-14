<?php

namespace App\Service;

use App\Entity\Embeddable\SmsNotificationConfig;
use App\Entity\SmsConfig;
use App\Repository\SmsConfigRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SmsNotificationService
{
    public function __construct(
        private HttpClientInterface $http,
        private SmsConfigRepository $repo,
        private LoggerInterface $logger,
    ) {}

    public function send(string $to, string $body, SmsConfig $cfg): bool
    {
        $sid = $cfg->getTwilioSid();
        try {
            $response = $this->http->request('POST', "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'auth_basic' => [$sid, $cfg->getTwilioToken()],
                'body'       => http_build_query([
                    'To'   => $to,
                    'From' => $cfg->getFromNumber(),
                    'Body' => $body,
                ]),
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'timeout' => 10,
            ]);
            return $response->getStatusCode() === 201;
        } catch (\Throwable $e) {
            $this->logger->warning('SMS send failed: ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, SmsNotificationConfig $projectConfig): void
    {
        if (!$projectConfig->isEnabled() || !$projectConfig->isOnCheckpoint() || !$projectConfig->getPhones()) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getTwilioSid()) return;

        $body = mb_strimwidth("MetSci: New checkpoint \"{$checkpointTitle}\" in {$projectTitle} ({$date}).", 0, 160, '…');
        foreach ($projectConfig->getPhones() as $phone) {
            $this->send($phone, $body, $cfg);
        }
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, SmsNotificationConfig $projectConfig): void
    {
        if (!$projectConfig->isEnabled() || !$projectConfig->isOnAnalysis() || !$projectConfig->getPhones()) return;
        $cfg = $this->repo->findConfig();
        if (!$cfg || !$cfg->isEnabled() || !$cfg->getTwilioSid()) return;

        $body = mb_strimwidth("MetSci: AI analysis done for \"{$checkpointTitle}\" in {$projectTitle}. Open MetSci to see results.", 0, 160, '…');
        foreach ($projectConfig->getPhones() as $phone) {
            $this->send($phone, $body, $cfg);
        }
    }
}
