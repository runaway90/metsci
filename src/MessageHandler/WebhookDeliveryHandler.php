<?php

namespace App\MessageHandler;

use App\Entity\WebhookDelivery;
use App\Message\WebhookDeliveryMessage;
use App\Repository\WebhookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsMessageHandler]
class WebhookDeliveryHandler
{
    private const MAX_ATTEMPTS = 3;
    private const RETRY_DELAYS = [60_000, 300_000]; // 1 min, 5 min (ms)

    public function __construct(
        private WebhookRepository    $webhookRepo,
        private EntityManagerInterface $em,
        private HttpClientInterface  $http,
        private MessageBusInterface  $bus,
    ) {}

    public function __invoke(WebhookDeliveryMessage $message): void
    {
        $webhook = $this->webhookRepo->find($message->webhookId);
        if (!$webhook || !$webhook->isActive()) {
            return;
        }

        $body = json_encode([
            'event'     => $message->event,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'data'      => $message->payload,
        ]);

        $headers = ['Content-Type' => 'application/json'];
        if ($secret = $webhook->getSecret()) {
            $headers['X-MetSci-Signature'] = 'sha256=' . hash_hmac('sha256', $body, $secret);
        }

        $status    = null;
        $errorMsg  = null;
        $succeeded = false;

        try {
            $response  = $this->http->request('POST', $webhook->getUrl(), [
                'body'    => $body,
                'headers' => $headers,
                'timeout' => 10,
            ]);
            $status    = $response->getStatusCode();
            $succeeded = $status >= 200 && $status < 300;
        } catch (\Throwable $e) {
            $errorMsg = substr($e->getMessage(), 0, 500);
        }

        $delivery = new WebhookDelivery();
        $delivery->setWebhook($webhook);
        $delivery->setEvent($message->event);
        $delivery->setHttpStatus($status);
        $delivery->setSuccess($succeeded);
        $delivery->setErrorMessage($errorMsg);
        $delivery->setAttempt($message->attempt);
        $this->em->persist($delivery);

        $webhook->setLastFiredAt(new \DateTimeImmutable());
        $webhook->setLastStatus($status ?? 0);
        $this->em->flush();

        if (!$succeeded && $message->attempt < self::MAX_ATTEMPTS) {
            $delayMs = self::RETRY_DELAYS[$message->attempt - 1] ?? 300_000;
            $this->bus->dispatch(
                new WebhookDeliveryMessage($message->webhookId, $message->event, $message->payload, $message->attempt + 1),
                [new DelayStamp($delayMs)]
            );
        }
    }
}
