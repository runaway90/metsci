<?php

namespace App\Repository;

use App\Entity\Checkpoint;
use App\Entity\CheckpointComment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CheckpointCommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CheckpointComment::class);
    }

    /** @return CheckpointComment[] */
    public function findByCheckpoint(Checkpoint $checkpoint): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.author', 'a')
            ->where('c.checkpoint = :cp')
            ->setParameter('cp', $checkpoint)
            ->orderBy('c.createdAt', 'ASC')
            ->getQuery()->getResult();
    }
}
