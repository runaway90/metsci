<?php

namespace App\Controller;

use App\Repository\CheckpointRepository;
use App\Repository\ProjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'dashboard')]
    public function index(ProjectRepository $projectRepo, CheckpointRepository $checkpointRepo): Response
    {
        $user     = $this->getUser();
        $projects = $projectRepo->findDashboardStats($user);

        $totalMetrics      = 0;
        $totalCheckpoints  = 0;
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

    #[Route('/about', name: 'about')]
    public function about(): Response
    {
        return $this->render('about.html.twig');
    }

    #[Route('/dashboard/charts', name: 'dashboard_charts')]
    public function charts(ProjectRepository $projectRepo, CacheInterface $cache): JsonResponse
    {
        $user     = $this->getUser();
        $cacheKey = 'dashboard_charts_' . $user->getId();

        return $cache->get($cacheKey, function (ItemInterface $item) use ($projectRepo, $user) {
            $item->expiresAfter(300);
            $projects = $projectRepo->findByUserWithMetricData($user);

        // Collect all metric data keyed by metric name
        $byName = [];

        foreach ($projects as $project) {
            $checkpointList = $project->getCheckpoints()->toArray();
            usort($checkpointList, fn($a, $b) => $a->getDate() <=> $b->getDate());

            foreach ($project->getValues() as $value) {
                foreach ($value->getMetrics() as $metric) {
                    if (!$metric->isActive()) {
                        continue;
                    }

                    $points = [];
                    foreach ($checkpointList as $cp) {
                        foreach ($cp->getMetricEntries() as $entry) {
                            if ($entry->getMetric()->getId() === $metric->getId()
                                && $entry->getValue() !== null
                                && is_numeric($entry->getValue())
                            ) {
                                $points[] = [
                                    'x'     => $cp->getDate()->format('Y-m-d'),
                                    'label' => $cp->getTitle(),
                                    'y'     => (float) $entry->getValue(),
                                ];
                                break;
                            }
                        }
                    }

                    if (empty($points)) {
                        continue;
                    }

                    $name = $metric->getName();
                    if (!isset($byName[$name])) {
                        $byName[$name] = ['name' => $name, 'unit' => $metric->getUnit() ?? '', 'series' => []];
                    }

                    // One series per project (deduplicate if same metric appears twice in same project)
                    $pid = $project->getId();
                    if (!isset($byName[$name]['series'][$pid])) {
                        $byName[$name]['series'][$pid] = [
                            'projectId'    => $pid,
                            'projectTitle' => $project->getTitle(),
                            'data'         => $points,
                        ];
                    }
                }
            }
        }

        $comparable       = [];
        $comparableNames  = [];
        $byProject        = [];

        foreach ($byName as $name => $metric) {
            $series = array_values($metric['series']);
            if (count($series) >= 2) {
                $comparable[]          = ['name' => $metric['name'], 'unit' => $metric['unit'], 'series' => $series];
                $comparableNames[$name] = true;
            }
        }

        // Per-project metrics not already in comparable
        foreach ($projects as $project) {
            $metrics = [];
            $checkpointList = $project->getCheckpoints()->toArray();
            usort($checkpointList, fn($a, $b) => $a->getDate() <=> $b->getDate());
            $checkpointLabels = array_map(fn($cp) => $cp->getTitle(), $checkpointList);

            foreach ($project->getValues() as $value) {
                foreach ($value->getMetrics() as $metric) {
                    if (!$metric->isActive() || isset($comparableNames[$metric->getName()])) {
                        continue;
                    }

                    $values = [];
                    foreach ($checkpointList as $cp) {
                        $found = null;
                        foreach ($cp->getMetricEntries() as $entry) {
                            if ($entry->getMetric()->getId() === $metric->getId()) {
                                $found = is_numeric($entry->getValue()) ? (float) $entry->getValue() : null;
                                break;
                            }
                        }
                        $values[] = $found;
                    }

                    if (array_filter($values, fn($v) => $v !== null)) {
                        $metrics[] = [
                            'name'   => $metric->getName(),
                            'unit'   => $metric->getUnit() ?? '',
                            'values' => $values,
                        ];
                    }
                }
            }

            if (!empty($metrics)) {
                $byProject[] = [
                    'projectId'    => $project->getId(),
                    'projectTitle' => $project->getTitle(),
                    'checkpoints'  => $checkpointLabels,
                    'metrics'      => $metrics,
                ];
            }
        }

            return new JsonResponse(['comparable' => $comparable, 'byProject' => $byProject]);
        });
    }
}
