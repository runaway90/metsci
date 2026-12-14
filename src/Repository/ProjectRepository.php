<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /** Returns all projects the user owns or is a member of, with no duplicates. */
    public function findByUser(User $user, string $order = 'DESC'): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.manager = :user OR EXISTS (
                SELECT 1 FROM App\Entity\ProjectMember m
                WHERE m.project = p AND m.user = :user
            )')
            ->setParameter('user', $user)
            ->orderBy('p.createdAt', $order)
            ->getQuery()
            ->getResult();
    }

    /** Same as findByUser but eager-loads checkpoints to avoid N+1 when iterating them. */
    public function findByUserWithCheckpoints(User $user): array
    {
        return $this->getEntityManager()->createQuery(
            'SELECT p, c
             FROM App\Entity\Project p
             LEFT JOIN p.checkpoints c
             WHERE p.manager = :user OR EXISTS (
                 SELECT 1 FROM App\Entity\ProjectMember m
                 WHERE m.project = p AND m.user = :user
             )
             ORDER BY p.createdAt DESC, c.date DESC'
        )->setParameter('user', $user)->getResult();
    }
}
