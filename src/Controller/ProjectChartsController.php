<?php

namespace App\Controller;

use App\Entity\Project;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ProjectChartsController extends AbstractController
{
    #[Route('/projects/{id}/charts-data', name: 'project_charts_data', requirements: ['id' => '\d+'])]
    public function chartsData(Project $project): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $project);

        $checkpoints  = [];
        $cpTimestamps = [];
        foreach ($project->getCheckpoints() as $cp) {
            $checkpoints[]  = $cp->getDate()->format('d M Y');
            $cpTimestamps[] = $cp->getDate()->getTimestamp();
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
                        'id'         => $metric->getId(),
                        'name'       => $metric->getName(),
                        'unit'       => $metric->getUnit(),
                        'values'     => $valuesByCheckpoint,
                        'analyzeUrl'  => $this->generateUrl('metric_analyze', [
                            'projectId' => $project->getId(),
                            'valueId'   => $value->getId(),
                            'id'        => $metric->getId(),
                        ]),
                        'analysis'    => $metric->getMetricAnalysis(),
                        'analyzedAt'  => $metric->getMetricAnalyzedAt()?->format('d M Y, H:i'),
                        'analyzedAtTs' => $metric->getMetricAnalyzedAt()?->getTimestamp(),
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
            'checkpoints'  => $checkpoints,
            'cpTimestamps' => $cpTimestamps,
            'values'       => $values,
        ]);
    }
}
