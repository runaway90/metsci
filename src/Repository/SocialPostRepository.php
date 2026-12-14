<?php

namespace App\Repository;

use App\Entity\SocialPost;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SocialPostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SocialPost::class);
    }

    /** @return SocialPost[] */
    public function findByUser(User $user, ?int $projectId = null, int $limit = 30, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('s')
            ->join('s.project', 'p')
            ->leftJoin('p.members', 'm')
            ->where('p.manager = :user OR m.user = :user')
            ->setParameter('user', $user)
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($projectId) {
            $qb->andWhere('p.id = :pid')->setParameter('pid', $projectId);
        }

        return $qb->getQuery()->getResult();
    }

    public function countByUser(User $user, ?int $projectId = null): int
    {
        $qb = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->join('s.project', 'p')
            ->leftJoin('p.members', 'm')
            ->where('p.manager = :user OR m.user = :user')
            ->setParameter('user', $user);

        if ($projectId) {
            $qb->andWhere('p.id = :pid')->setParameter('pid', $projectId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
