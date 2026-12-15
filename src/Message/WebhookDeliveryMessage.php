<?php

namespace App\Message;

final class WebhookDeliveryMessage
{
    public function __construct(
        public readonly int    $webhookId,
        public readonly string $event,
        public readonly array  $payload,
        public readonly int    $attempt = 1,
    ) {}
}
