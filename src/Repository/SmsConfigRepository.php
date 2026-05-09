<?php

namespace App\Repository;

use App\Entity\SmsConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SmsConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SmsConfig::class);
    }

    public function findConfig(): ?SmsConfig
    {
        return $this->findOneBy([]);
    }
}
