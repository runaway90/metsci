<?php

namespace App\Controller;

use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Repository\CheckpointRepository;
use App\Repository\ProjectRepository;
use App\Repository\SmtpConfigRepository;
use App\Service\ClaudeAnalysisService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/compare', name: 'compare_')]
class CompareController extends AbstractController
{
    #[Route('', name: 'index')]
    public function index(ProjectRepository $repo): Response
    {
        $projects = $repo->findByUser($this->getUser(), 'ASC');

        $projectsData = array_map(fn(Project $p) => [
            'id'           => $p->getId(),
            'title'        => $p->getTitle(),
            'jiraEnabled'  => $p->getJira()->isEnabled() && $p->getJira()->getUrl() && $p->getJira()->getProjectKey(),
            'jiraIssueUrl' => $this->generateUrl('project_jira_issue', ['id' => $p->getId()]),
        ], $projects);

        return $this->render('compare/index.html.twig', [
            'projectsData' => $projectsData,
        ]);
    }

    #[Route('/checkpoints', name: 'checkpoints')]
    public function checkpoints(Request $request, ProjectRepository $projectRepo): JsonResponse
    {
        $project = $projectRepo->find((int) $request->query->get('id'));
        if (!$project) {
            return $this->json([], 404);
        }
        $this->denyAccessUnlessGranted('view', $project);

        $result = [];
        foreach ($project->getCheckpoints() as $cp) {
            $result[] = [
                'id'        => $cp->getId(),
                'title'     => $cp->getTitle(),
                'date'      => $cp->getDate()->format('d M Y'),
                'timestamp' => $cp->getDate()->getTimestamp(),
            ];
        }

        return $this->json($result);
    }

    #[Route('/data', name: 'data')]
    public function data(Request $request, ProjectRepository $projectRepo, CheckpointRepository $cpRepo): JsonResponse
    {
        $projectId = (int) $request->query->get('project');
        $fromId    = (int) $request->query->get('from');
        $toId      = (int) $request->query->get('to');

        $project = $projectRepo->find($projectId);
        if (!$project) {
            return $this->json(['error' => 'Project not found'], 404);
        }
        $this->denyAccessUnlessGranted('view', $project);

        /** @var Checkpoint $from */
        $from = $cpRepo->find($fromId);
        /** @var Checkpoint $to */
        $to = $cpRepo->find($toId);

        if (!$from || !$to || $from->getProject()->getId() !== $projectId || $to->getProject()->getId() !== $projectId) {
            return $this->json(['error' => 'Invalid checkpoints'], 400);
        }

        // Build lookup maps metricId => float value
        $fromMap = [];
        foreach ($from->getMetricEntries() as $entry) {
            if ($entry->getValue() !== null) {
                $fromMap[$entry->getMetric()->getId()] = (float) $entry->getValue();
            }
        }
        $toMap = [];
        foreach ($to->getMetricEntries() as $entry) {
            if ($entry->getValue() !== null) {
                $toMap[$entry->getMetric()->getId()] = (float) $entry->getValue();
            }
        }

        $groups = [];
        foreach ($project->getValues() as $pv) {
            $metrics = [];
            foreach ($pv->getMetrics() as $metric) {
                if (!$metric->isActive()) {
                    continue;
                }
                $mid = $metric->getId();
                $fv  = $fromMap[$mid] ?? null;
                $tv  = $toMap[$mid]  ?? null;

                if ($fv === null && $tv === null) {
                    continue;
                }

                $delta        = ($fv !== null && $tv !== null) ? round($tv - $fv, 6) : null;
                $deltaPercent = ($delta !== null && $fv != 0) ? round($delta / abs($fv) * 100, 1) : null;

                $metrics[] = [
                    'name'         => $metric->getName(),
                    'unit'         => $metric->getUnit() ?? '',
                    'fromValue'    => $fv,
                    'toValue'      => $tv,
                    'delta'        => $delta,
                    'deltaPercent' => $deltaPercent,
                ];
            }
            if ($metrics) {
                $groups[] = ['name' => $pv->getName(), 'metrics' => $metrics];
            }
        }

        return $this->json([
            'from'   => ['id' => $from->getId(), 'title' => $from->getTitle(), 'date' => $from->getDate()->format('d M Y')],
            'to'     => ['id' => $to->getId(),   'title' => $to->getTitle(),   'date' => $to->getDate()->format('d M Y')],
            'groups' => $groups,
        ]);
    }

    #[Route('/analyze', name: 'analyze', methods: ['POST'])]
    public function analyze(
        Request $request,
        ProjectRepository $projectRepo,
        CheckpointRepository $cpRepo,
        ClaudeAnalysisService $claude,
        RateLimiterFactory $aiCallsLimiter
    ): JsonResponse {
        $limiter = $aiCallsLimiter->create($this->getUser()->getUserIdentifier());
        if (!$limiter->consume()->isAccepted()) {
            return $this->json(['error' => 'Too many requests. Please wait before running another analysis.'], 429);
        }

        $d         = json_decode($request->getContent(), true);
        $project   = $projectRepo->find((int) ($d['projectId'] ?? 0));
        if (!$project) return $this->json(['error' => 'Project not found'], 404);
        $this->denyAccessUnlessGranted('view', $project);

        /** @var Checkpoint $from */
        $from = $cpRepo->find((int) $d['fromId']);
        /** @var Checkpoint $to */
        $to   = $cpRepo->find((int) $d['toId']);
        if (!$from || !$to) return $this->json(['error' => 'Invalid checkpoints'], 400);

        $selectedNames = $d['metricIds'] ?? [];

        // Build delta list for selected metrics
        $fromMap = [];
        foreach ($from->getMetricEntries() as $e) {
            if ($e->getValue() !== null) $fromMap[$e->getMetric()->getId()] = (float) $e->getValue();
        }
        $toMap = [];
        foreach ($to->getMetricEntries() as $e) {
            if ($e->getValue() !== null) $toMap[$e->getMetric()->getId()] = (float) $e->getValue();
        }

        $deltas = [];
        foreach ($project->getValues() as $pv) {
            foreach ($pv->getMetrics() as $metric) {
                if (!$metric->isActive() || !in_array($metric->getName(), $selectedNames, true)) continue;
                $mid = $metric->getId();
                $fv  = $fromMap[$mid] ?? null;
                $tv  = $toMap[$mid]  ?? null;
                if ($fv === null && $tv === null) continue;
                $delta        = ($fv !== null && $tv !== null) ? round($tv - $fv, 6) : null;
                $deltaPercent = ($delta !== null && $fv != 0) ? round($delta / abs($fv) * 100, 1) : null;
                $deltas[] = [
                    'name'         => $metric->getName(),
                    'unit'         => $metric->getUnit() ?? '',
                    'fromValue'    => $fv,
                    'toValue'      => $tv,
                    'delta'        => $delta,
                    'deltaPercent' => $deltaPercent,
                ];
            }
        }

        try {
            $result = $claude->analyzeCheckpointComparison(
                $project->getTitle(),
                $project->getCharter() ?? '',
                $from->getTitle(), $from->getDate()->format('d M Y'),
                $to->getTitle(),   $to->getDate()->format('d M Y'),
                $deltas
            );
            return $this->json(['ok' => true, 'result' => $result]);
        } catch (\Throwable) {
            return $this->json(['ok' => false, 'error' => 'Analysis failed. Check AI integration settings.'], 500);
        }
    }

    #[Route('/send-email', name: 'send_email', methods: ['POST'])]
    public function sendEmail(
        Request $request,
        ProjectRepository $projectRepo,
        CheckpointRepository $cpRepo,
        SmtpConfigRepository $smtpRepo
    ): JsonResponse {
        $d = json_decode($request->getContent(), true);

        $smtp = $smtpRepo->findConfig();
        if (!$smtp || !$smtp->isEnabled() || !$smtp->getHost()) {
            return $this->json(['ok' => false, 'message' => 'SMTP is not configured. Go to Settings → Notifications.']);
        }

        $project = $projectRepo->find((int) ($d['projectId'] ?? 0));
        if (!$project) return $this->json(['ok' => false, 'message' => 'Project not found.']);
        $this->denyAccessUnlessGranted('view', $project);

        $from = $cpRepo->find((int) ($d['fromId'] ?? 0));
        $to   = $cpRepo->find((int) ($d['toId']   ?? 0));

        $recipient  = trim($d['email'] ?? '');
        $analysis   = $d['analysis'] ?? [];
        $metricRows = $d['metrics']  ?? [];

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return $this->json(['ok' => false, 'message' => 'Invalid recipient email.']);
        }

        // Build HTML email body
        $body = $this->buildEmailHtml($project->getTitle(), $from, $to, $metricRows, $analysis);

        $prefix  = $project->getEmail()->getSubjectPrefix() ?: '[MetSci]';
        $subject = "{$prefix} Checkpoint Analysis — {$project->getTitle()}";

        try {
            $tls = $smtp->getEncryption() !== 'none';
            $transport = new EsmtpTransport($smtp->getHost(), $smtp->getPort() ?? 587, $tls);
            if ($smtp->getUsername()) $transport->setUsername($smtp->getUsername());
            if ($smtp->getPassword()) $transport->setPassword($smtp->getPassword());

            $mailer = new Mailer($transport);
            $email  = (new Email())
                ->from(new Address($smtp->getFromEmail() ?? $smtp->getUsername(), $smtp->getFromName() ?? 'MetSci'))
                ->to($recipient)
                ->subject($subject)
                ->html($body);

            $mailer->send($email);
            return $this->json(['ok' => true, 'message' => "Sent to {$recipient}."]);
        } catch (\Throwable) {
            return $this->json(['ok' => false, 'message' => 'Failed to send email. Check SMTP settings.']);
        }
    }

    private function buildEmailHtml(
        string $projectTitle,
        ?Checkpoint $from,
        ?Checkpoint $to,
        array $metricRows,
        array $analysis
    ): string {
        return $this->renderView('email/checkpoint_analysis.html.twig', [
            'project_title' => $projectTitle,
            'from_label'    => $from ? "{$from->getTitle()} ({$from->getDate()->format('d M Y')})" : '—',
            'to_label'      => $to   ? "{$to->getTitle()} ({$to->getDate()->format('d M Y')})"     : '—',
            'generated_at'  => date('d M Y, H:i'),
            'metrics'       => $metricRows,
            'analysis'      => $analysis,
        ]);
    }
}
