<?php

namespace App\Controller;

use App\Repository\ProjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicProjectController extends AbstractController
{
    #[Route('/p/{slug}', name: 'public_project')]
    public function show(string $slug, ProjectRepository $repo): Response
    {
        $project = $repo->findOneBy(['slug' => $slug, 'isPublic' => true]);
        if (!$project) {
            throw $this->createNotFoundException('Project not found or not public.');
        }

        $checkpoints = $project->getCheckpoints()->toArray();
        usort($checkpoints, fn($a, $b) => $b->getDate() <=> $a->getDate());
        $latestCheckpoints = array_slice($checkpoints, 0, 5);

        return $this->render('public/project.html.twig', [
            'project'           => $project,
            'latestCheckpoints' => $latestCheckpoints,
        ]);
    }
}
