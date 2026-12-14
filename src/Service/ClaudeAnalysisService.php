<?php

namespace App\Service;

use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Entity\ProjectValue;

class ClaudeAnalysisService
{
    private array $entryIndexCache = [];

    public function __construct(private AnthropicClient $anthropic) {}

    public function analyzeMetric(\App\Entity\Metric $metric): array
    {
        $project = $metric->getProjectValue()->getProject();
        $history = $this->buildSingleMetricHistory($metric);

        $prompt = strtr(PromptDefaults::METRIC, [
            '{{CHARTER}}'            => $project->getCharter() ?? 'No project charter provided.',
            '{{VALUE_NAME}}'         => $metric->getProjectValue()->getName(),
            '{{METRIC_NAME}}'        => $metric->getName(),
            '{{METRIC_UNIT}}'        => $metric->getUnit() ? " ({$metric->getUnit()})" : '',
            '{{METRIC_DESCRIPTION}}' => $metric->getDescription() ?? '',
            '{{METRIC_HISTORY}}'     => $history,
        ]);

        return $this->call($prompt);
    }

    public function analyzeProjectTrends(Project $project): array
    {
        $prompt = strtr(PromptDefaults::TRENDS, [
            '{{CHARTER}}'     => $project->getCharter() ?? 'No project charter provided.',
            '{{ALL_METRICS}}' => $this->buildFullProjectHistory($project),
        ]);

        return $this->call($prompt);
    }

    public function analyzePerValue(Checkpoint $checkpoint, ProjectValue $value): array
    {
        $template = $checkpoint->getProject()->getPerValuePrompt() ?? PromptDefaults::PER_VALUE;

        $prompt = strtr($template, [
            '{{CHARTER}}'           => $checkpoint->getProject()->getCharter() ?? 'No project charter provided.',
            '{{VALUE_NAME}}'        => $value->getName(),
            '{{VALUE_DESCRIPTION}}' => $value->getDescription() ?? '',
            '{{METRIC_HISTORY}}'    => $this->buildMetricHistory($checkpoint, $value),
            '{{DATE}}'              => $checkpoint->getDate()->format('d M Y'),
            '{{NOTES}}'             => $checkpoint->getNotes() ?? '',
        ]);

        return $this->call($prompt);
    }

    public function analyzeCrossCutting(Checkpoint $checkpoint): array
    {
        $template = $checkpoint->getProject()->getCrossCuttingPrompt() ?? PromptDefaults::CROSS_CUTTING;

        $prompt = strtr($template, [
            '{{CHARTER}}'     => $checkpoint->getProject()->getCharter() ?? 'No project charter provided.',
            '{{ALL_METRICS}}' => $this->buildAllMetricsHistory($checkpoint),
            '{{DATE}}'        => $checkpoint->getDate()->format('d M Y'),
            '{{NOTES}}'       => $checkpoint->getNotes() ?? '',
        ]);

        return $this->call($prompt);
    }

    public function analyzeCheckpointComparison(
        string $projectTitle,
        string $charter,
        string $fromTitle,
        string $fromDate,
        string $toTitle,
        string $toDate,
        array  $metricDeltas
    ): array {
        $lines = [];
        foreach ($metricDeltas as $m) {
            $unit   = $m['unit'] ? " {$m['unit']}" : '';
            $from   = $m['fromValue'] !== null ? $m['fromValue'] . $unit : 'no data';
            $to     = $m['toValue']   !== null ? $m['toValue']   . $unit : 'no data';
            $change = '';
            if ($m['delta'] !== null) {
                $sign    = $m['delta'] >= 0 ? '+' : '';
                $pct     = $m['deltaPercent'] !== null ? " ({$sign}{$m['deltaPercent']}%)" : '';
                $change  = " [Δ {$sign}{$m['delta']}{$unit}{$pct}]";
            }
            $lines[] = "- {$m['name']}: {$from} → {$to}{$change}";
        }

        $prompt = strtr(PromptDefaults::COMPARISON, [
            '{{PROJECT}}'       => $projectTitle,
            '{{CHARTER}}'       => $charter ?: 'No project charter provided.',
            '{{FROM_TITLE}}'    => $fromTitle,
            '{{FROM_DATE}}'     => $fromDate,
            '{{TO_TITLE}}'      => $toTitle,
            '{{TO_DATE}}'       => $toDate,
            '{{METRIC_DELTAS}}' => implode("\n", $lines),
        ]);

        return $this->call($prompt);
    }

    /** @return array<int, \App\Entity\MetricEntry> keyed by metric ID */
    private function entryIndex(\App\Entity\Checkpoint $cp): array
    {
        $id = $cp->getId();
        if (!isset($this->entryIndexCache[$id])) {
            $map = [];
            foreach ($cp->getMetricEntries() as $entry) {
                $map[$entry->getMetric()->getId()] = $entry;
            }
            $this->entryIndexCache[$id] = $map;
        }
        return $this->entryIndexCache[$id];
    }

    private function buildSingleMetricHistory(\App\Entity\Metric $metric): string
    {
        $project  = $metric->getProjectValue()->getProject();
        $targetId = $metric->getId();
        $lines    = [];

        foreach ($project->getCheckpoints() as $cp) {
            $entry = $this->entryIndex($cp)[$targetId] ?? null;
            if ($entry) {
                $val     = $entry->getValue() ?? 'N/A';
                $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                $lines[] = "- {$cp->getTitle()} ({$cp->getDate()->format('d M Y')}): {$val}{$comment}";
            }
        }

        return implode("\n", $lines) ?: 'No data recorded yet.';
    }

    private function buildFullProjectHistory(Project $project): string
    {
        $lines = [];

        foreach ($project->getValues() as $value) {
            $lines[] = "## Value: {$value->getName()}";

            foreach ($project->getCheckpoints() as $cp) {
                $cpLines  = ["  ### {$cp->getTitle()} ({$cp->getDate()->format('d M Y')})"];
                $hasData  = false;
                $entryIdx = $this->entryIndex($cp);

                foreach ($value->getMetrics() as $metric) {
                    if (!$metric->isActive()) continue;
                    $entry = $entryIdx[$metric->getId()] ?? null;
                    if ($entry) {
                        $val     = $entry->getValue() ?? 'N/A';
                        $unit    = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                        $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                        $cpLines[] = "    - {$metric->getName()}: {$val}{$unit}{$comment}";
                        $hasData = true;
                    }
                }

                if ($hasData) {
                    $lines[] = implode("\n", $cpLines);
                }
            }
        }

        return implode("\n\n", $lines) ?: 'No metric data available yet.';
    }

    private function buildMetricHistory(Checkpoint $currentCheckpoint, ProjectValue $value): string
    {
        $project = $currentCheckpoint->getProject();
        $lines   = [];

        foreach ($project->getCheckpoints() as $cp) {
            $cpLines  = ["### Checkpoint: {$cp->getTitle()} ({$cp->getDate()->format('d M Y')})"];
            $hasData  = false;
            $entryIdx = $this->entryIndex($cp);

            foreach ($value->getMetrics() as $metric) {
                if (!$metric->isActive()) continue;
                $entry = $entryIdx[$metric->getId()] ?? null;
                if ($entry) {
                    $val     = $entry->getValue() ?? 'N/A';
                    $unit    = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                    $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                    $cpLines[] = "  - {$metric->getName()}: {$val}{$unit}{$comment}";
                    $hasData = true;
                }
            }

            if ($hasData) {
                $lines[] = implode("\n", $cpLines);
            }

            if ($cp->getId() === $currentCheckpoint->getId()) {
                break;
            }
        }

        return implode("\n\n", $lines) ?: 'No metric data available yet.';
    }

    private function buildAllMetricsHistory(Checkpoint $currentCheckpoint): string
    {
        $project = $currentCheckpoint->getProject();
        $lines   = [];

        foreach ($project->getValues() as $value) {
            $lines[] = "## Value: {$value->getName()}";

            foreach ($project->getCheckpoints() as $cp) {
                $cpLines  = ["  ### {$cp->getTitle()} ({$cp->getDate()->format('d M Y')})"];
                $hasData  = false;
                $entryIdx = $this->entryIndex($cp);

                foreach ($value->getMetrics() as $metric) {
                    if (!$metric->isActive()) continue;
                    $entry = $entryIdx[$metric->getId()] ?? null;
                    if ($entry) {
                        $val     = $entry->getValue() ?? 'N/A';
                        $unit    = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                        $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                        $cpLines[] = "    - {$metric->getName()}: {$val}{$unit}{$comment}";
                        $hasData = true;
                    }
                }

                if ($hasData) {
                    $lines[] = implode("\n", $cpLines);
                }

                if ($cp->getId() === $currentCheckpoint->getId()) {
                    break;
                }
            }
        }

        return implode("\n\n", $lines) ?: 'No metric data available yet.';
    }

    private function call(string $prompt, int $maxTokens = 1024): array
    {
        return $this->anthropic->call($prompt, $maxTokens);
    }
}
