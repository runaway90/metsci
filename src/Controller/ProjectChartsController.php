<?php

namespace App\Controller;

use App\Entity\Project;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ProjectChartsController extends AbstractController
{
    #[Route('/projects/{id}/charts-data', name: 'project_charts_data', requirements: ['id' => '\d+'])]
    public function chartsData(Project $project): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);

        $checkpoints = [];
        foreach ($project->getCheckpoints() as $cp) {
            $checkpoints[] = $cp->getDate()->format('d M Y');
        }

        $values = [];
        foreach ($project->getValues() as $value) {
            $metrics = [];
            foreach ($value->getMetrics() as $metric) {
                if (!$metric->isActive()) {
                    continue;
                }

                $valuesByCheckpoint = [];
                foreach ($project->getCheckpoints() as $cp) {
                    $found = null;
                    foreach ($cp->getMetricEntries() as $entry) {
                        if ($entry->getMetric()->getId() === $metric->getId()) {
                            $found = $entry->getValue();
                            break;
                        }
                    }
                    $valuesByCheckpoint[] = $found;
                }

                if (array_filter($valuesByCheckpoint, fn($v) => $v !== null)) {
                    $metrics[] = [
                        'name'   => $metric->getName(),
                        'unit'   => $metric->getUnit(),
                        'values' => $valuesByCheckpoint,
                    ];
                }
            }

            if ($metrics) {
                $values[] = [
                    'name'    => $value->getName(),
                    'metrics' => $metrics,
                ];
            }
        }

        return $this->json([
            'checkpoints' => $checkpoints,
            'values'      => $values,
        ]);
    }
}
