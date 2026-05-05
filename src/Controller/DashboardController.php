<?php

namespace App\Controller;

use App\Repository\CheckpointRepository;
use App\Repository\ProjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'dashboard')]
    public function index(ProjectRepository $projectRepo, CheckpointRepository $checkpointRepo): Response
    {
        $user = $this->getUser();
        $projects = $projectRepo->findBy(['manager' => $user], ['createdAt' => 'DESC']);

        $totalMetrics = 0;
        $totalCheckpoints = 0;
        $recentCheckpoints = [];

        foreach ($projects as $project) {
            $totalCheckpoints += $project->getCheckpoints()->count();
            foreach ($project->getValues() as $value) {
                $totalMetrics += $value->getMetrics()->count();
            }
            foreach ($project->getCheckpoints() as $cp) {
                $recentCheckpoints[] = ['checkpoint' => $cp, 'project' => $project];
            }
        }

        usort($recentCheckpoints, fn($a, $b) => $b['checkpoint']->getDate() <=> $a['checkpoint']->getDate());
        $recentCheckpoints = array_slice($recentCheckpoints, 0, 5);

        return $this->render('dashboard/index.html.twig', [
            'projects'          => $projects,
            'totalCheckpoints'  => $totalCheckpoints,
            'totalMetrics'      => $totalMetrics,
            'recentCheckpoints' => $recentCheckpoints,
        ]);
    }
}
