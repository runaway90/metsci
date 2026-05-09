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
}
