<?php

namespace App\Repository;

use App\Entity\LinkedInConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class LinkedInConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LinkedInConfig::class);
    }

    public function findConfig(): ?LinkedInConfig
    {
        return $this->findOneBy([]);
    }
}
