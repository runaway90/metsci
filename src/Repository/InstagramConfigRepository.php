<?php

namespace App\Repository;

use App\Entity\InstagramConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InstagramConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InstagramConfig::class);
    }

    public function findConfig(): ?InstagramConfig
    {
        return $this->findOneBy([]);
    }
}
