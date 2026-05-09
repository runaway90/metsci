<?php

namespace App\Service;

use App\Entity\SmsConfig;

class SmsNotificationService
{
    public function send(string $to, string $body, SmsConfig $cfg): bool
    {
        $sid = $cfg->getTwilioSid();
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'To'   => $to,
                'From' => $cfg->getFromNumber(),
                'Body' => $body,
            ]),
            CURLOPT_USERPWD        => "{$sid}:{$cfg->getTwilioToken()}",
            CURLOPT_TIMEOUT        => 10,
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code === 201;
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
