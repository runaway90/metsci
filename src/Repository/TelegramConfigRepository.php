<?php

namespace App\Repository;

use App\Entity\TelegramConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TelegramConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TelegramConfig::class);
    }

    public function findConfig(): ?TelegramConfig
    {
        return $this->findOneBy([]);
    }
}
