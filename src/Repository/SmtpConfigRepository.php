<?php

namespace App\Repository;

use App\Entity\SmtpConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SmtpConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SmtpConfig::class);
    }

    public function findConfig(): ?SmtpConfig
    {
        return $this->findOneBy([]) ?: null;
    }
}
