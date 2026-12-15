<?php

namespace App\Repository;

use App\Entity\Webhook;
use App\Entity\WebhookDelivery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class WebhookDeliveryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebhookDelivery::class);
    }

    /** @return WebhookDelivery[] */
    public function findRecentByWebhook(Webhook $webhook, int $limit = 20): array
    {
        return $this->createQueryBuilder('d')
            ->where('d.webhook = :wh')
            ->setParameter('wh', $webhook)
            ->orderBy('d.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }
}
