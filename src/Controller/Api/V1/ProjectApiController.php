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
    public function list(ProjectRepository $repo, Request $request): JsonResponse
    {
        $projects = $repo->findByUser($this->getUser());

        $page    = max(1, (int) $request->query->get('page', 1));
        $perPage = min(100, max(1, (int) $request->query->get('per_page', 20)));
        $total   = count($projects);
        $slice   = array_slice($projects, ($page - 1) * $perPage, $perPage);

        return $this->json([
            'data'  => array_map(fn(Project $p) => $this->serializeProject($p), $slice),
            'meta'  => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int) ceil($total / $perPage)],
        ]);
    }

    #[Route('/projects/{id}', name: 'projects_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(Project $project): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);
        return $this->json($this->serializeProject($project, true));
    }

    #[Route('/projects/{id}', name: 'projects_update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Project $project, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);

        $d = json_decode($request->getContent(), true) ?? [];

        if (isset($d['title'])) {
            $project->setTitle(mb_strimwidth(trim($d['title']), 0, 254, '…'));
        }
        if (array_key_exists('description', $d)) {
            $project->setDescription($d['description'] ?: null);
        }
        if (array_key_exists('charter', $d)) {
            $project->setCharter($d['charter'] ?: null);
        }
        if (isset($d['startDate'])) {
            $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $d['startDate']);
            if ($parsed) $project->setStartDate($parsed);
        }
        if (isset($d['endDate'])) {
            $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $d['endDate']);
            if ($parsed) $project->setEndDate($parsed);
        }

        $em->flush();
        return $this->json($this->serializeProject($project));
    }

    #[Route('/projects/{id}', name: 'projects_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Project $project, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('manage', $project);
        $em->remove($project);
        $em->flush();
        return $this->json(null, 204);
    }

    #[Route('/projects/{id}/checkpoints', name: 'projects_checkpoints', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function checkpoints(Project $project, Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);

        $cps = $project->getCheckpoints()->toArray();
        usort($cps, fn($a, $b) => $b->getDate() <=> $a->getDate());

        $page    = max(1, (int) $request->query->get('page', 1));
        $perPage = min(100, max(1, (int) $request->query->get('per_page', 20)));
        $total   = count($cps);
        $slice   = array_slice($cps, ($page - 1) * $perPage, $perPage);

        return $this->json([
            'data' => array_map(fn($cp) => [
                'id'        => $cp->getId(),
                'title'     => $cp->getTitle(),
                'date'      => $cp->getDate()->format('Y-m-d'),
                'status'    => $cp->getStatus(),
                'createdAt' => $cp->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ], $slice),
            'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int) ceil($total / $perPage)],
        ]);
    }

    #[Route('/projects/{id}/checkpoints', name: 'projects_checkpoints_create', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function createCheckpoint(Project $project, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $project);

        $d     = json_decode($request->getContent(), true) ?? [];
        $title = mb_strimwidth(trim($d['title'] ?? ''), 0, 254, '…');
        $date  = isset($d['date']) ? \DateTimeImmutable::createFromFormat('Y-m-d', $d['date']) : false;

        if (!$title) return $this->json(['error' => 'title is required'], 422);
        if (!$date)  return $this->json(['error' => 'date must be YYYY-MM-DD'], 422);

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
            'startDate'   => $p->getStartDate()?->format('Y-m-d'),
            'endDate'     => $p->getEndDate()?->format('Y-m-d'),
            'createdAt'   => $p->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];

        if ($full) {
            $data['values'] = $p->getValues()->map(fn($v) => [
                'id'      => $v->getId(),
                'name'    => $v->getName(),
                'metrics' => $v->getMetrics()->filter(fn($m) => $m->isActive())->map(fn($m) => [
                    'id'              => $m->getId(),
                    'name'            => $m->getName(),
                    'unit'            => $m->getUnit(),
                    'target'          => $m->getTarget(),
                    'targetDirection' => $m->getTargetDirection(),
                ])->getValues(),
            ])->getValues();
        }

        return $data;
    }
}
