<?php

namespace App\Service;

use App\Entity\Checkpoint;
use App\Entity\User;
use App\Entity\Webhook;
use App\Message\WebhookDeliveryMessage;
use App\Repository\WebhookRepository;
use Symfony\Component\Messenger\MessageBusInterface;

class WebhookDispatcher
{
    public function __construct(
        private WebhookRepository $repo,
        private MessageBusInterface $bus
    ) {}

    public function dispatchCheckpointCreated(Checkpoint $checkpoint): void
    {
        $user = $checkpoint->getProject()->getManager();
        $this->dispatch($user, Webhook::EVENT_CHECKPOINT_CREATED, [
            'checkpointId'  => $checkpoint->getId(),
            'checkpointTitle' => $checkpoint->getTitle(),
            'date'          => $checkpoint->getDate()->format('Y-m-d'),
            'projectId'     => $checkpoint->getProject()->getId(),
            'projectTitle'  => $checkpoint->getProject()->getTitle(),
        ]);
    }

    public function dispatchAnalysisDone(Checkpoint $checkpoint): void
    {
        $user = $checkpoint->getProject()->getManager();
        $this->dispatch($user, Webhook::EVENT_ANALYSIS_DONE, [
            'checkpointId'  => $checkpoint->getId(),
            'checkpointTitle' => $checkpoint->getTitle(),
            'projectId'     => $checkpoint->getProject()->getId(),
            'projectTitle'  => $checkpoint->getProject()->getTitle(),
        ]);
    }

    private function dispatch(User $user, string $event, array $payload): void
    {
        $webhooks = $this->repo->findActiveForEvent($user, $event);
        foreach ($webhooks as $webhook) {
            if ($webhook->handlesEvent($event)) {
                $this->bus->dispatch(new WebhookDeliveryMessage($webhook->getId(), $event, $payload));
            }
        }
    }
}
