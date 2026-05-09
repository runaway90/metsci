<?php

namespace App\Controller;

use App\Entity\Project;
use App\Repository\ProjectRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

#[Route('/report', name: 'report_')]
class ReportController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ProjectRepository $repo): Response
    {
        $projects = $repo->findByUser($this->getUser(), 'ASC');

        $projectsData = array_map(fn(Project $p) => [
            'id'    => $p->getId(),
            'title' => $p->getTitle(),
        ], $projects);

        return $this->render('report/index.html.twig', [
            'projectsData' => $projectsData,
        ]);
    }

    #[Route('/metrics', name: 'metrics')]
    public function metrics(Request $request, ProjectRepository $repo): JsonResponse
    {
        $project = $repo->find((int) $request->query->get('id'));
        if (!$project) {
            return $this->json([], 404);
        }
        $this->denyAccessUnlessGranted('view', $project);

        $groups = [];
        foreach ($project->getValues() as $pv) {
            $metrics = [];
            foreach ($pv->getMetrics() as $metric) {
                if (!$metric->isActive()) {
                    continue;
                }
                $metrics[] = [
                    'id'          => $metric->getId(),
                    'name'        => $metric->getName(),
                    'unit'        => $metric->getUnit() ?? '',
                    'hasAnalysis' => $metric->getMetricAnalysis() !== null,
                ];
            }
            if ($metrics) {
                $groups[] = ['name' => $pv->getName(), 'metrics' => $metrics];
            }
        }

        return $this->json([
            'groups'       => $groups,
            'hasTrends'    => $project->getTrendsAnalysis() !== null,
            'checkpoints'  => $project->getCheckpoints()->count(),
        ]);
    }

    #[Route('/generate', name: 'generate', methods: ['POST'])]
    public function generate(Request $request, ProjectRepository $repo, Environment $twig): Response
    {
        $d         = json_decode($request->getContent(), true);
        $project   = $repo->find((int) ($d['projectId'] ?? 0));

        if (!$project) {
            return new Response('Project not found', 404);
        }
        $this->denyAccessUnlessGranted('view', $project);

        $selectedIds           = array_map('intval', $d['metricIds'] ?? []);
        $includeTrends         = (bool) ($d['includeTrends'] ?? true);
        $includeMetricAnalysis = (bool) ($d['includeMetricAnalysis'] ?? true);

        // Build sections: value group → metrics → checkpoint data
        $sections = [];
        foreach ($project->getValues() as $pv) {
            $metrics = [];
            foreach ($pv->getMetrics() as $metric) {
                if (!$metric->isActive() || !in_array($metric->getId(), $selectedIds, true)) {
                    continue;
                }

                // Map metricId → entry per checkpoint
                $rows = [];
                foreach ($project->getCheckpoints() as $cp) {
                    $entry = null;
                    foreach ($cp->getMetricEntries() as $e) {
                        if ($e->getMetric()->getId() === $metric->getId()) {
                            $entry = $e;
                            break;
                        }
                    }
                    if ($entry && $entry->getValue() !== null) {
                        $rows[] = [
                            'date'    => $cp->getDate()->format('d M Y'),
                            'title'   => $cp->getTitle(),
                            'value'   => (float) $entry->getValue(),
                            'comment' => $entry->getComment(),
                        ];
                    }
                }

                if (!$rows) {
                    continue;
                }

                $metrics[] = [
                    'name'       => $metric->getName(),
                    'unit'       => $metric->getUnit() ?? '',
                    'rows'       => $rows,
                    'analysis'   => $includeMetricAnalysis ? $metric->getMetricAnalysis() : null,
                    'analyzedAt' => $metric->getMetricAnalyzedAt()?->format('d M Y'),
                ];
            }
            if ($metrics) {
                $sections[] = ['name' => $pv->getName(), 'metrics' => $metrics];
            }
        }

        $html = $twig->render('report/pdf.html.twig', [
            'project'      => $project,
            'sections'     => $sections,
            'trends'       => $includeTrends ? $project->getTrendsAnalysis() : null,
            'trendsAt'     => $project->getTrendsAnalyzedAt()?->format('d M Y'),
            'generatedAt'  => new \DateTimeImmutable(),
            'metricsCount' => array_sum(array_map(fn($s) => count($s['metrics']), $sections)),
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        $slug     = preg_replace('/[^a-z0-9]+/i', '-', strtolower($project->getTitle()));
        $filename = sprintf('metsci-%s-%s.pdf', $slug, date('Y-m-d'));

        return new Response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }
}
