<?php

namespace App\Repository;

use App\Entity\Article;
use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /** @return Article[] */
    public function findByProject(Project $project): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.project = :project')
            ->setParameter('project', $project)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return Article[] */
    public function findByUser(\App\Entity\User $user, ?int $projectId = null, int $limit = 30, int $offset = 0): array
    {
        $qb = $this->createQueryBuilder('a')
            ->join('a.project', 'p')
            ->leftJoin('p.members', 'm')
            ->where('p.manager = :user OR m.user = :user')
            ->setParameter('user', $user)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($projectId) {
            $qb->andWhere('p.id = :pid')->setParameter('pid', $projectId);
        }

        return $qb->getQuery()->getResult();
    }

    public function countByUser(\App\Entity\User $user, ?int $projectId = null): int
    {
        $qb = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->join('a.project', 'p')
            ->leftJoin('p.members', 'm')
            ->where('p.manager = :user OR m.user = :user')
            ->setParameter('user', $user);

        if ($projectId) {
            $qb->andWhere('p.id = :pid')->setParameter('pid', $projectId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
