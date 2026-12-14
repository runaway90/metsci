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
        $fromLabel    = $from ? "{$from->getTitle()} ({$from->getDate()->format('d M Y')})" : '—';
        $toLabel      = $to   ? "{$to->getTitle()} ({$to->getDate()->format('d M Y')})"     : '—';
        $generatedAt  = date('d M Y, H:i');

        $metricsHtml = '';
        foreach ($metricRows as $m) {
            $delta = $m['delta'] !== null
                ? sprintf('%+.4g%s (%+.1f%%)', $m['delta'], $m['unit'] ? ' '.$m['unit'] : '', $m['deltaPercent'] ?? 0)
                : '—';
            $fv = $m['fromValue'] !== null ? $m['fromValue'] . ($m['unit'] ? ' '.$m['unit'] : '') : '—';
            $tv = $m['toValue']   !== null ? $m['toValue']   . ($m['unit'] ? ' '.$m['unit'] : '') : '—';
            $metricsHtml .= "<tr><td style='padding:5px 10px;border-bottom:1px solid #f1f5f9;'>{$m['name']}</td>"
                . "<td style='padding:5px 10px;border-bottom:1px solid #f1f5f9;'>{$fv}</td>"
                . "<td style='padding:5px 10px;border-bottom:1px solid #f1f5f9;'>{$tv}</td>"
                . "<td style='padding:5px 10px;border-bottom:1px solid #f1f5f9;font-weight:bold;'>{$delta}</td></tr>";
        }

        $listHtml = fn(array $items, string $color) =>
            '<ul style="margin:4px 0 0;padding-left:18px;color:'.$color.';">'
            . implode('', array_map(fn($i) => "<li style='margin-bottom:3px;font-size:13px;'>$i</li>", (array) $items))
            . '</ul>';

        return <<<HTML
<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;color:#1e293b;max-width:640px;margin:0 auto;">
<div style="background:#4f46e5;padding:20px 28px;border-radius:8px 8px 0 0;">
  <p style="color:rgba(255,255,255,.7);font-size:11px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;margin:0 0 6px">MetSci · Checkpoint Analysis</p>
  <h1 style="color:white;font-size:20px;margin:0;">{$projectTitle}</h1>
</div>
<div style="border:1px solid #e2e8f0;border-top:none;border-radius:0 0 8px 8px;padding:24px 28px;">
  <p style="font-size:13px;color:#64748b;margin:0 0 20px;">
    Comparing <strong style="color:#1e293b;">{$fromLabel}</strong>
    &nbsp;→&nbsp;
    <strong style="color:#1e293b;">{$toLabel}</strong>
  </p>

  <h3 style="font-size:13px;color:#475569;text-transform:uppercase;letter-spacing:.5px;margin:0 0 8px;">Metrics</h3>
  <table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:24px;">
    <thead>
      <tr style="background:#f8fafc;">
        <th style="padding:6px 10px;text-align:left;font-size:11px;color:#94a3b8;text-transform:uppercase;">Metric</th>
        <th style="padding:6px 10px;text-align:left;font-size:11px;color:#94a3b8;text-transform:uppercase;">A</th>
        <th style="padding:6px 10px;text-align:left;font-size:11px;color:#94a3b8;text-transform:uppercase;">B</th>
        <th style="padding:6px 10px;text-align:left;font-size:11px;color:#94a3b8;text-transform:uppercase;">Change</th>
      </tr>
    </thead>
    <tbody>{$metricsHtml}</tbody>
  </table>

  <h3 style="font-size:13px;color:#475569;text-transform:uppercase;letter-spacing:.5px;margin:0 0 8px;">AI Analysis</h3>
  <p style="font-size:14px;line-height:1.6;color:#334155;margin:0 0 16px;">{$analysis['summary']}</p>

  <p style="font-size:12px;font-weight:bold;color:#16a34a;margin:0 0 4px;">↑ Highlights</p>
  {$listHtml((array) ($analysis['highlights'] ?? []), '#166534')}

  <p style="font-size:12px;font-weight:bold;color:#dc2626;margin:16px 0 4px;">⚠ Concerns</p>
  {$listHtml((array) ($analysis['concerns'] ?? []), '#991b1b')}

  <p style="font-size:12px;font-weight:bold;color:#4f46e5;margin:16px 0 4px;">→ Recommendations</p>
  {$listHtml((array) ($analysis['recommendations'] ?? []), '#3730a3')}

  <p style="font-size:11px;color:#94a3b8;margin:24px 0 0;border-top:1px solid #f1f5f9;padding-top:16px;">
    Sent by MetSci · Generated {$generatedAt}
  </p>
</div>
</body></html>
HTML;
    }
}
