<?php

namespace App\Repository;

use App\Entity\AiIntegration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AiIntegrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AiIntegration::class);
    }

    public function findActive(): ?AiIntegration
    {
        return $this->findOneBy(['isActive' => true]);
    }

    public function findByProvider(string $provider): ?AiIntegration
    {
        return $this->findOneBy(['provider' => $provider]);
    }
}
