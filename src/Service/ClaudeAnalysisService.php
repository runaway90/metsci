<?php

namespace App\Service;

use App\Entity\AiAnalysis;
use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Entity\ProjectValue;
use App\Repository\AiIntegrationRepository;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ClaudeAnalysisService
{
    private const FALLBACK_MODEL = 'claude-sonnet-4-6';

    public const DEFAULT_PER_VALUE_PROMPT = <<<'PROMPT'
You are an expert scientific project analyst. Analyze the following data for a research project.

## Project Charter
{{CHARTER}}

## Value Being Analyzed
**{{VALUE_NAME}}**
{{VALUE_DESCRIPTION}}

## Metric History Across Checkpoints
{{METRIC_HISTORY}}

## Current Checkpoint
Date: {{DATE}}
Notes: {{NOTES}}

Please answer the following three questions. Be specific, concise, and evidence-based. Each answer should be 2-4 sentences.

1. **Trend analysis**: Analyze the current numerical metric values and their trends in the context of this value and the current project situation.

2. **Future outlook**: What do the current metric values and trends imply for the future of the project and achieving this value by the project's end?

3. **Metric quality**: Do the comments on metrics indicate problems with their measurement, or a need to modify or further explain any metrics?

Respond ONLY with a valid JSON object with exactly these three keys: "trend_analysis", "future_outlook", "metric_quality".
PROMPT;

    public const DEFAULT_METRIC_PROMPT = <<<'PROMPT'
You are an expert scientific project analyst. Analyze the trend of a single metric across all project checkpoints.

## Project Charter
{{CHARTER}}

## Value Context
**{{VALUE_NAME}}**

## Metric: {{METRIC_NAME}}{{METRIC_UNIT}}
{{METRIC_DESCRIPTION}}

## History
{{METRIC_HISTORY}}

Please answer the following three questions. Be specific, concise, and evidence-based. 2-3 sentences each.

1. **Trend**: Describe the direction and pattern of this metric. Is it improving, declining, or stagnant?

2. **Forecast**: Based on the current trend, where is this metric likely to be by the end of the project?

3. **Action**: What specific action should the team take regarding this metric in the next period?

Respond ONLY with a valid JSON object with exactly these three keys: "trend", "forecast", "action".
PROMPT;

    public const DEFAULT_TRENDS_PROMPT = <<<'PROMPT'
You are an expert scientific project analyst. Analyze the overall metric trends for the entire project lifecycle so far.

## Project Charter
{{CHARTER}}

## Full Metrics History (all values, all checkpoints)
{{ALL_METRICS}}

Please answer the following four questions. Be specific, concise, and evidence-based. Each answer should be 2-4 sentences.

1. **Key trends**: Which metrics show the strongest positive or negative trends? What is the overall direction of the project?

2. **Concerns**: Are there any metrics with worrying trends, stagnation, or inconsistencies that need attention?

3. **Recommendations**: Based on the trends, what should the team focus on in the next period to improve outcomes?

4. **Overall assessment**: What is the overall health of this project based on its metric history? Give a brief summary.

Respond ONLY with a valid JSON object with exactly these four keys: "key_trends", "concerns", "recommendations", "overall_assessment".
PROMPT;

    public const DEFAULT_CROSS_CUTTING_PROMPT = <<<'PROMPT'
You are an expert scientific project analyst. Analyze all metrics across all project values.

## Project Charter
{{CHARTER}}

## All Metrics — History Across Checkpoints
{{ALL_METRICS}}

## Current Checkpoint
Date: {{DATE}}
Notes: {{NOTES}}

Please answer the following five questions. Be specific, concise, and evidence-based. Each answer should be 2-4 sentences.

1. **Contradictions**: Do you notice any contradictions or inconsistencies in the metric values? Are there metrics pointing in conflicting directions?

2. **Scientific value**: What do the current metric values imply for the scientific value of this project?

3. **Practical value**: What do the current metric values imply for the practical/applied value of this project?

4. **Team collaboration**: What do the current metric values imply for the quality of team collaboration?

5. **PM satisfaction**: What do the current metric values imply for the project manager's satisfaction with the project's progress?

Respond ONLY with a valid JSON object with exactly these five keys: "contradictions", "scientific_value", "practical_value", "team_collaboration", "pm_satisfaction".
PROMPT;

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $apiKey,
        private AiIntegrationRepository $integrationRepo,
    ) {}

    private function resolvedKey(): string
    {
        $active = $this->integrationRepo->findActive();
        if ($active && $active->getProvider() === 'anthropic') {
            return $active->getApiKey();
        }
        return $this->apiKey;
    }

    private function resolvedModel(): string
    {
        $active = $this->integrationRepo->findActive();
        if ($active && $active->getProvider() === 'anthropic') {
            return $active->getSelectedModel();
        }
        return self::FALLBACK_MODEL;
    }

    public function analyzeMetric(\App\Entity\Metric $metric): array
    {
        $project = $metric->getProjectValue()->getProject();
        $history = $this->buildSingleMetricHistory($metric);

        $prompt = strtr(self::DEFAULT_METRIC_PROMPT, [
            '{{CHARTER}}'            => $project->getCharter() ?? 'No project charter provided.',
            '{{VALUE_NAME}}'         => $metric->getProjectValue()->getName(),
            '{{METRIC_NAME}}'        => $metric->getName(),
            '{{METRIC_UNIT}}'        => $metric->getUnit() ? " ({$metric->getUnit()})" : '',
            '{{METRIC_DESCRIPTION}}' => $metric->getDescription() ?? '',
            '{{METRIC_HISTORY}}'     => $history,
        ]);

        return $this->call($prompt);
    }

    /** @return array<int, \App\Entity\MetricEntry> keyed by metric ID */
    private function entryIndex(\App\Entity\Checkpoint $cp): array
    {
        $map = [];
        foreach ($cp->getMetricEntries() as $entry) {
            $map[$entry->getMetric()->getId()] = $entry;
        }
        return $map;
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

    public function analyzeProjectTrends(Project $project): array
    {
        $prompt = strtr(self::DEFAULT_TRENDS_PROMPT, [
            '{{CHARTER}}'     => $project->getCharter() ?? 'No project charter provided.',
            '{{ALL_METRICS}}' => $this->buildFullProjectHistory($project),
        ]);

        return $this->call($prompt);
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

    public function analyzePerValue(Checkpoint $checkpoint, ProjectValue $value): array
    {
        $template = $checkpoint->getProject()->getPerValuePrompt() ?? self::DEFAULT_PER_VALUE_PROMPT;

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
        $template = $checkpoint->getProject()->getCrossCuttingPrompt() ?? self::DEFAULT_CROSS_CUTTING_PROMPT;

        $prompt = strtr($template, [
            '{{CHARTER}}'     => $checkpoint->getProject()->getCharter() ?? 'No project charter provided.',
            '{{ALL_METRICS}}' => $this->buildAllMetricsHistory($checkpoint),
            '{{DATE}}'        => $checkpoint->getDate()->format('d M Y'),
            '{{NOTES}}'       => $checkpoint->getNotes() ?? '',
        ]);

        return $this->call($prompt);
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

    public const DEFAULT_COMPARISON_PROMPT = <<<'PROMPT'
You are an expert scientific project analyst comparing two research checkpoints.

Project: {{PROJECT}}
Charter: {{CHARTER}}

Checkpoint A (baseline): {{FROM_TITLE}} ({{FROM_DATE}})
Checkpoint B (comparison): {{TO_TITLE}} ({{TO_DATE}})

Metric changes:
{{METRIC_DELTAS}}

Analyze the progress between these two checkpoints. Be specific, concise, and evidence-based.

Respond ONLY with valid JSON with exactly these four keys:
- "summary": 2-3 sentence overall assessment of how the project progressed between checkpoints
- "highlights": array of up to 3 notable improvements or positive changes (each a single sentence)
- "concerns": array of up to 3 declining metrics or areas needing attention (each a single sentence)
- "recommendations": array of up to 3 specific actionable next steps based on the data (each a single sentence)
PROMPT;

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

        $prompt = strtr(self::DEFAULT_COMPARISON_PROMPT, [
            '{{PROJECT}}'      => $projectTitle,
            '{{CHARTER}}'      => $charter ?: 'No project charter provided.',
            '{{FROM_TITLE}}'   => $fromTitle,
            '{{FROM_DATE}}'    => $fromDate,
            '{{TO_TITLE}}'     => $toTitle,
            '{{TO_DATE}}'      => $toDate,
            '{{METRIC_DELTAS}}' => implode("\n", $lines),
        ]);

        return $this->call($prompt);
    }

    private function call(string $prompt, int $maxTokens = 1024): array
    {
        $response = $this->httpClient->request('POST', 'https://api.anthropic.com/v1/messages', [
            'headers' => [
                'x-api-key'         => $this->resolvedKey(),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'json' => [
                'model'      => $this->resolvedModel(),
                'max_tokens' => $maxTokens,
                'messages'   => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ],
        ]);

        $data = $response->toArray();
        $text = $data['content'][0]['text'] ?? '';

        if (preg_match('/\{.*\}/s', $text, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        throw new \RuntimeException("Claude returned non-JSON response: {$text}");
    }

    public function generateScienceArticle(Project $project): array
    {
        $title      = $project->getTitle();
        $charter    = $project->getCharter() ?? 'No charter provided.';
        $history    = $this->buildCheckpointHistoryForArticle($project);
        $highlights = $this->buildAnalysisHighlights($project);

        $prompt = <<<PROMPT
You are a scientific writer creating a comprehensive project report article.

## Project: {$title}

## Charter
{$charter}

## Project History — Checkpoints & Metrics
{$history}

## AI Analysis Highlights
{$highlights}

Write a well-structured research article in Markdown format. Use specific numbers and data from the history above. Be factual, professional, and evidence-based.

Include these sections (use ## for headings):
- Abstract (150–200 words)
- Introduction
- Methodology & Approach
- Results & Key Findings
- Discussion
- Conclusion & Next Steps

Respond ONLY with valid JSON containing exactly three keys:
- "title": a compelling, specific article title (string)
- "excerpt": 2–3 sentence teaser for listing pages (string)
- "content": full Markdown article (string, 1500–2500 words)
PROMPT;

        return $this->call($prompt, 4000);
    }

    public function generateSocialPost(Project $project, ?\App\Entity\Checkpoint $checkpoint = null): string
    {
        if (!$checkpoint) {
            $checkpoints = $project->getCheckpoints();
            $checkpoint  = $checkpoints->last() ?: null;
        }

        $cpBlock = 'No checkpoint data available.';
        if ($checkpoint) {
            $lines = [
                "## Checkpoint: {$checkpoint->getTitle()} ({$checkpoint->getDate()->format('d M Y')})",
            ];
            if ($checkpoint->getNotes()) {
                $lines[] = "Notes: {$checkpoint->getNotes()}";
            }
            $lines[] = '';
            $lines[] = '### Metrics';
            foreach ($checkpoint->getMetricEntries() as $entry) {
                $metric  = $entry->getMetric();
                $val     = $entry->getValue() ?? 'N/A';
                $unit    = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                $lines[] = "- {$metric->getName()}: {$val}{$unit}";
            }
            foreach ($checkpoint->getAnalyses() as $analysis) {
                if ($analysis->getStatus() === 'done' && $analysis->getResult()) {
                    $result = $analysis->getResult();
                    if ($analysis->getType() === 'cross_cutting' && isset($result['scientific_value'])) {
                        $lines[] = '';
                        $lines[] = '### AI Analysis';
                        $lines[] = $result['scientific_value'];
                        break;
                    }
                }
            }
            $cpBlock = implode("\n", $lines);
        }

        $charter = $project->getCharter() ?? '';
        if (strlen($charter) > 300) {
            $charter = substr($charter, 0, 300) . '…';
        }

        $projectTitle = $project->getTitle();
        $prompt = <<<PROMPT
You are a social media manager for a scientific research organization.

## Project: {$projectTitle}
{$charter}

{$cpBlock}

Write an engaging social media post about this research update. Requirements:
- Professional yet accessible to a general audience
- Mention 1–2 specific metrics or numbers
- 2–3 short paragraphs
- End with 3–5 relevant hashtags
- Total length: 400–600 characters
- Suitable for LinkedIn (and adaptable for Facebook/Instagram)

Respond ONLY with valid JSON: {"content": "the post text"}
PROMPT;

        $result = $this->call($prompt, 600);
        return $result['content'] ?? '';
    }

    private function buildCheckpointHistoryForArticle(Project $project): string
    {
        $lines = [];

        foreach ($project->getCheckpoints() as $cp) {
            $lines[] = "### {$cp->getTitle()} ({$cp->getDate()->format('d M Y')})";
            if ($cp->getNotes()) {
                $lines[] = "Notes: {$cp->getNotes()}";
            }
            foreach ($cp->getMetricEntries() as $entry) {
                $metric  = $entry->getMetric();
                $val     = $entry->getValue() ?? 'N/A';
                $unit    = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                $lines[] = "- {$metric->getName()}: {$val}{$unit}{$comment}";
            }
            $lines[] = '';
        }

        return implode("\n", $lines) ?: 'No checkpoint data available.';
    }

    private function buildAnalysisHighlights(Project $project): string
    {
        $lines = [];

        foreach ($project->getCheckpoints() as $cp) {
            foreach ($cp->getAnalyses() as $analysis) {
                if ($analysis->getStatus() !== 'done' || !$analysis->getResult()) {
                    continue;
                }
                $result  = $analysis->getResult();
                $cpTitle = $cp->getTitle();

                if ($analysis->getType() === 'cross_cutting') {
                    foreach (['scientific_value', 'key_trends', 'overall_assessment'] as $key) {
                        if (!empty($result[$key])) {
                            $label   = ucwords(str_replace('_', ' ', $key));
                            $lines[] = "- [{$cpTitle}] {$label}: {$result[$key]}";
                        }
                    }
                }
            }
        }

        return implode("\n", $lines) ?: 'No AI analyses available.';
    }
}
