<?php

namespace App\Service;

class TeamsNotificationService
{
    public function __construct(private readonly string $appUrl = '') {}

    public function send(string $webhookUrl, array $card): bool
    {
        $ch = curl_init($webhookUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($card),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 8,
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code >= 200 && $code < 300;
    }

    public function notifyCheckpointCreated(string $projectTitle, string $checkpointTitle, string $date, string $checkpointUrl, string $webhookUrl): void
    {
        $card = [
            '@type'      => 'MessageCard',
            '@context'   => 'https://schema.org/extensions',
            'themeColor' => '4F46E5',
            'summary'    => "New checkpoint: {$checkpointTitle}",
            'sections'   => [[
                'activityTitle'    => "New Checkpoint — {$projectTitle}",
                'activitySubtitle' => $date,
                'activityText'     => "**{$checkpointTitle}** has been recorded.",
                'facts'            => [
                    ['name' => 'Project',    'value' => $projectTitle],
                    ['name' => 'Checkpoint', 'value' => $checkpointTitle],
                    ['name' => 'Date',       'value' => $date],
                ],
                'markdown' => true,
            ]],
        ];

        if ($checkpointUrl) {
            $card['potentialAction'] = [[
                '@type'   => 'OpenUri',
                'name'    => 'View Checkpoint',
                'targets' => [['os' => 'default', 'uri' => $checkpointUrl]],
            ]];
        }

        $this->send($webhookUrl, $card);
    }

    public function notifyAnalysisDone(string $projectTitle, string $checkpointTitle, string $date, array $highlights, string $webhookUrl): void
    {
        $facts = [];
        foreach ($highlights as $h) {
            $facts[] = ['name' => $h['label'], 'value' => mb_strimwidth($h['text'], 0, 200, '…')];
        }

        $card = [
            '@type'      => 'MessageCard',
            '@context'   => 'https://schema.org/extensions',
            'themeColor' => '059669',
            'summary'    => "AI Analysis complete — {$checkpointTitle}",
            'sections'   => [[
                'activityTitle'    => "AI Analysis Complete — {$projectTitle}",
                'activitySubtitle' => "{$checkpointTitle} · {$date}",
                'facts'            => $facts ?: [['name' => 'Status', 'value' => 'Analysis completed successfully']],
                'markdown'         => true,
            ]],
        ];

        $this->send($webhookUrl, $card);
    }

    public function buildCheckpointUrl(int $checkpointId): string
    {
        if (!$this->appUrl) {
            return '';
        }
        return rtrim($this->appUrl, '/') . '/checkpoints/' . $checkpointId;
    }
}
