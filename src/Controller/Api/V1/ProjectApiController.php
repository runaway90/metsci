<?php

namespace App\Controller\Api\V1;

use App\Entity\Project;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1', name: 'api_v1_')]
#[IsGranted('ROLE_USER')]
class ProjectApiController extends AbstractController
{
    #[Route('/projects', name: 'projects_list', methods: ['GET'])]
    public function list(ProjectRepository $repo): JsonResponse
    {
        $projects = $repo->findByUser($this->getUser());
        return $this->json(array_map(fn(Project $p) => $this->serializeProject($p), $projects));
    }

    #[Route('/projects/{id}', name: 'projects_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(Project $project): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);
        return $this->json($this->serializeProject($project, true));
    }

    #[Route('/projects/{id}/checkpoints', name: 'projects_checkpoints', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function checkpoints(Project $project): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);

        $cps = $project->getCheckpoints()->toArray();
        usort($cps, fn($a, $b) => $b->getDate() <=> $a->getDate());

        return $this->json(array_map(fn($cp) => [
            'id'        => $cp->getId(),
            'title'     => $cp->getTitle(),
            'date'      => $cp->getDate()->format('Y-m-d'),
            'status'    => $cp->getStatus(),
            'createdAt' => $cp->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ], $cps));
    }

    #[Route('/projects/{id}/checkpoints', name: 'projects_checkpoints_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function createCheckpoint(Project $project, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);

        $d     = json_decode($request->getContent(), true) ?? [];
        $title = mb_strimwidth(trim($d['title'] ?? ''), 0, 254, '…');
        $date  = isset($d['date']) ? \DateTimeImmutable::createFromFormat('Y-m-d', $d['date']) : false;

        if (!$title) {
            return $this->json(['error' => 'title is required'], 422);
        }
        if (!$date) {
            return $this->json(['error' => 'date must be YYYY-MM-DD'], 422);
        }

        $cp = new \App\Entity\Checkpoint();
        $cp->setProject($project);
        $cp->setTitle($title);
        $cp->setDate($date);
        if (!empty($d['notes'])) {
            $cp->setNotes(mb_strimwidth(trim($d['notes']), 0, 5000, '…'));
        }
        $em->persist($cp);
        $em->flush();

        return $this->json([
            'id'    => $cp->getId(),
            'title' => $cp->getTitle(),
            'date'  => $cp->getDate()->format('Y-m-d'),
        ], 201);
    }

    private function serializeProject(Project $p, bool $full = false): array
    {
        $data = [
            'id'          => $p->getId(),
            'title'       => $p->getTitle(),
            'description' => $p->getDescription(),
            'status'      => $p->getStatus(),
            'isPublic'    => $p->isPublic(),
            'slug'        => $p->getSlug(),
            'createdAt'   => $p->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];

        if ($full) {
            $data['values'] = $p->getValues()->map(fn($v) => [
                'id'      => $v->getId(),
                'name'    => $v->getName(),
                'metrics' => $v->getMetrics()->filter(fn($m) => $m->isActive())->map(fn($m) => [
                    'id'   => $m->getId(),
                    'name' => $m->getName(),
                    'unit' => $m->getUnit(),
                ])->getValues(),
            ])->getValues();
        }

        return $data;
    }
}
