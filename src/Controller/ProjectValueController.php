<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\ProjectValue;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/projects/{projectId}/values', name: 'project_value_')]
class ProjectValueController extends AbstractController
{
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(int $projectId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $project = $em->find(Project::class, $projectId);
        $this->denyAccessUnlessGranted('edit', $project);

        $data = json_decode($request->getContent(), true);

        $value = new ProjectValue();
        $value->setProject($project);
        $value->setName($data['name']);
        $value->setDescription($data['description'] ?? null);

        $em->persist($value);
        $em->flush();

        return $this->json([
            'id' => $value->getId(),
            'name' => $value->getName(),
            'description' => $value->getDescription(),
        ]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $projectId, ProjectValue $value, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $value->getProject());
        $em->remove($value);
        $em->flush();
        return $this->json(['ok' => true]);
    }
}
