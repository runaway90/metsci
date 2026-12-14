<?php

namespace App\Service;

use App\Entity\SmsConfig;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SmsNotificationService
{
    public function __construct(private HttpClientInterface $http) {}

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
        } catch (\Throwable) {
            return false;
        }
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, array $phones, SmsConfig $cfg): void
    {
        $body = mb_strimwidth("MetSci: New checkpoint \"{$checkpointTitle}\" in {$projectTitle} ({$date}).", 0, 160, '…');
        foreach ($phones as $phone) {
            $this->send($phone, $body, $cfg);
        }
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, array $phones, SmsConfig $cfg): void
    {
        $body = mb_strimwidth("MetSci: AI analysis done for \"{$checkpointTitle}\" in {$projectTitle}. Open MetSci to see results.", 0, 160, '…');
        foreach ($phones as $phone) {
            $this->send($phone, $body, $cfg);
        }
    }
}
