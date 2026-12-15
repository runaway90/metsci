<?php

namespace App\Controller\Api\V1;

use App\Entity\Checkpoint;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1', name: 'api_v1_checkpoint_')]
#[IsGranted('ROLE_USER')]
class CheckpointApiController extends AbstractController
{
    #[Route('/checkpoints/{id}', name: 'get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(Checkpoint $checkpoint): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $checkpoint->getProject());

        $entries = [];
        foreach ($checkpoint->getMetricEntries() as $entry) {
            $metric = $entry->getMetric();
            if (!$metric->isActive()) continue;
            $entries[] = [
                'metricId'   => $metric->getId(),
                'metricName' => $metric->getName(),
                'unit'       => $metric->getUnit(),
                'value'      => $entry->getValue() !== null ? (float) $entry->getValue() : null,
                'comment'    => $entry->getComment(),
            ];
        }

        $analyses = [];
        foreach ($checkpoint->getAnalyses() as $analysis) {
            if ($analysis->getStatus() !== 'done' || !$analysis->getResult()) continue;
            $analyses[] = [
                'type'   => $analysis->getType(),
                'result' => $analysis->getResult(),
            ];
        }

        return $this->json([
            'id'        => $checkpoint->getId(),
            'title'     => $checkpoint->getTitle(),
            'date'      => $checkpoint->getDate()->format('Y-m-d'),
            'notes'     => $checkpoint->getNotes(),
            'status'    => $checkpoint->getStatus(),
            'entries'   => $entries,
            'analyses'  => $analyses,
            'createdAt' => $checkpoint->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ]);
    }

    #[Route('/checkpoints/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Checkpoint $checkpoint, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        $d = json_decode($request->getContent(), true) ?? [];

        if (isset($d['title'])) {
            $checkpoint->setTitle(mb_strimwidth(trim($d['title']), 0, 254, '…'));
        }
        if (array_key_exists('notes', $d)) {
            $checkpoint->setNotes($d['notes'] ? mb_strimwidth(trim($d['notes']), 0, 5000, '…') : null);
        }
        if (isset($d['date'])) {
            $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $d['date']);
            if ($parsed) $checkpoint->setDate($parsed);
        }

        $em->flush();

        return $this->json([
            'id'    => $checkpoint->getId(),
            'title' => $checkpoint->getTitle(),
            'date'  => $checkpoint->getDate()->format('Y-m-d'),
            'notes' => $checkpoint->getNotes(),
        ]);
    }

    #[Route('/checkpoints/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Checkpoint $checkpoint, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());
        $em->remove($checkpoint);
        $em->flush();
        return $this->json(null, 204);
    }
}
