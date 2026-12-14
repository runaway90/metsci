<?php

namespace App\Repository;

use App\Entity\Checkpoint;
use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CheckpointRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Checkpoint::class);
    }

    /**
     * Loads all checkpoints for a project with their metric entries and metrics in one query,
     * populating the Doctrine identity map so subsequent collection access requires no extra queries.
     */
    public function loadProjectCheckpointsEager(Project $project): void
    {
        $this->getEntityManager()->createQuery(
            'SELECT c, e, m
             FROM App\Entity\Checkpoint c
             LEFT JOIN c.metricEntries e
             LEFT JOIN e.metric m
             WHERE c.project = :project
             ORDER BY c.date ASC'
        )->setParameter('project', $project)
         ->getResult();
    }
}
