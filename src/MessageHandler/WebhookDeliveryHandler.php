<?php

namespace App\MessageHandler;

use App\Message\WebhookDeliveryMessage;
use App\Repository\WebhookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsMessageHandler]
class WebhookDeliveryHandler
{
    public function __construct(
        private WebhookRepository $webhookRepo,
        private EntityManagerInterface $em,
        private HttpClientInterface $http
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

        try {
            $response = $this->http->request('POST', $webhook->getUrl(), [
                'body'    => $body,
                'headers' => $headers,
                'timeout' => 10,
            ]);
            $status = $response->getStatusCode();
        } catch (\Throwable) {
            $status = 0;
        }

        $webhook->setLastFiredAt(new \DateTimeImmutable());
        $webhook->setLastStatus($status);
        $this->em->flush();
    }
}
