<?php

namespace App\Controller;

use App\Entity\Metric;
use App\Entity\Project;
use App\Entity\ProjectValue;
use App\Repository\ProjectRepository;
use App\Service\ClaudeAnalysisService;
use App\Service\ProjectTemplates;
use App\Service\PromptDefaults;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/projects', name: 'project_')]
class ProjectController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ProjectRepository $repo): Response
    {
        $projects = $repo->findByUser($this->getUser());

        return $this->render('project/index.html.twig', [
            'projects' => $projects,
        ]);
    }

    #[Route('/new', name: 'new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $project = new Project();
            $project->setTitle($request->request->get('title'));
            $project->setDescription($request->request->get('description'));
            $project->setCharter($request->request->get('charter'));
            $project->setManager($this->getUser());

            if ($startDate = $request->request->get('start_date')) {
                $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
                if ($parsed) {
                    $project->setStartDate($parsed);
                }
            }
            if ($endDate = $request->request->get('end_date')) {
                $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
                if ($parsed) {
                    $project->setEndDate($parsed);
                }
            }

            $em->persist($project);

            $templateKey = $request->request->get('template', '');
            if ($templateKey && ($tpl = ProjectTemplates::get($templateKey))) {
                foreach ($tpl['values'] as $valueData) {
                    $pv = new ProjectValue();
                    $pv->setProject($project);
                    $pv->setName($valueData['name']);
                    $em->persist($pv);

                    foreach ($valueData['metrics'] as $metricData) {
                        $m = new Metric();
                        $m->setProjectValue($pv);
                        $m->setName($metricData['name']);
                        $m->setUnit($metricData['unit'] ?? null);
                        $m->setTarget($metricData['target'] ?? null);
                        $m->setTargetDirection($metricData['direction'] ?? 'up');
                        $em->persist($m);
                    }
                }
            }

            $em->flush();

            $this->addFlash('success', 'Project created.');
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/new.html.twig', [
            'templates' => ProjectTemplates::all(),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'])]
    public function show(Project $project): Response
    {
        $this->denyAccessUnlessGranted('view', $project);

        return $this->render('project/show.html.twig', [
            'project'         => $project,
            'defaultPerValue' => PromptDefaults::PER_VALUE,
            'defaultCross'    => PromptDefaults::CROSS_CUTTING,
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'])]
    public function edit(Project $project, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('edit', $project);

        if ($request->isMethod('POST')) {
            $project->setTitle($request->request->get('title'));
            $project->setDescription($request->request->get('description'));
            $project->setCharter($request->request->get('charter'));

            if ($startDate = $request->request->get('start_date')) {
                $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
                if ($parsed) {
                    $project->setStartDate($parsed);
                }
            }
            if ($endDate = $request->request->get('end_date')) {
                $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
                if ($parsed) {
                    $project->setEndDate($parsed);
                }
            }

            $em->flush();
            $this->addFlash('success', 'Project updated.');
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        return $this->render('project/edit.html.twig', ['project' => $project]);
    }

    #[Route('/{id}/analyze-trends', name: 'analyze_trends', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function analyzeTrends(Project $project, EntityManagerInterface $em, ClaudeAnalysisService $claude, RateLimiterFactory $aiCallsLimiter): JsonResponse
    {
        $limiter = $aiCallsLimiter->create($this->getUser()->getUserIdentifier());
        if (!$limiter->consume()->isAccepted()) {
            return $this->json(['error' => 'Too many requests. Please wait before running another analysis.'], 429);
        }

        $this->denyAccessUnlessGranted('edit', $project);

        $result = $claude->analyzeProjectTrends($project);
        $project->setTrendsAnalysis($result);
        $project->setTrendsAnalyzedAt(new \DateTimeImmutable());
        $em->flush();

        return $this->json([
            'analysis'   => $result,
            'analyzedAt' => $project->getTrendsAnalyzedAt()->format('d M Y, H:i'),
        ]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Project $project, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('manage', $project);
        $em->remove($project);
        $em->flush();
        $this->addFlash('success', 'Project deleted.');
        return $this->redirectToRoute('project_index');
    }
}
