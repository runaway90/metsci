<?php

namespace App\Controller;

use App\Entity\Checkpoint;
use App\Entity\Metric;
use App\Entity\MetricEntry;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/checkpoints/{checkpointId}/entries', name: 'metric_entry_')]
class MetricEntryController extends AbstractController
{
    #[Route('', name: 'save', methods: ['POST'])]
    public function save(int $checkpointId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $checkpoint = $em->find(Checkpoint::class, $checkpointId);
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        $data = json_decode($request->getContent(), true);

        foreach ($data['entries'] as $metricId => $entryData) {
            $metric = $em->find(Metric::class, (int) $metricId);
            if (!$metric) {
                continue;
            }

            $entry = $em->getRepository(MetricEntry::class)->findOneBy([
                'metric' => $metric,
                'checkpoint' => $checkpoint,
            ]);

            if (!$entry) {
                $entry = new MetricEntry();
                $entry->setMetric($metric);
                $entry->setCheckpoint($checkpoint);
                $em->persist($entry);
            }

            $value = $entryData['value'] !== '' ? $entryData['value'] : null;
            $entry->setValue($value);
            $entry->setComment($entryData['comment'] ?? null);
        }

        $em->flush();

        return $this->json(['ok' => true]);
    }
}
