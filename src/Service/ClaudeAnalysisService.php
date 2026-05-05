<?php

namespace App\Service;

use App\Entity\AiAnalysis;
use App\Entity\Checkpoint;
use App\Entity\ProjectValue;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ClaudeAnalysisService
{
    private const MODEL = 'claude-sonnet-4-6';
    private const API_URL = 'https://api.anthropic.com/v1/messages';

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $apiKey,
    ) {}

    public function analyzePerValue(Checkpoint $checkpoint, ProjectValue $value): array
    {
        $history = $this->buildMetricHistory($checkpoint, $value);
        $charter = $checkpoint->getProject()->getCharter() ?? 'No project charter provided.';

        $prompt = <<<PROMPT
You are an expert scientific project analyst. Analyze the following data for a research project.

## Project Charter
{$charter}

## Value Being Analyzed
**{$value->getName()}**
{$value->getDescription()}

## Metric History Across Checkpoints
{$history}

## Current Checkpoint
Date: {$checkpoint->getDate()->format('d M Y')}
Notes: {$checkpoint->getNotes()}

Please answer the following three questions. Be specific, concise, and evidence-based. Each answer should be 2-4 sentences.

1. **Trend analysis**: Analyze the current numerical metric values and their trends in the context of this value and the current project situation.

2. **Future outlook**: What do the current metric values and trends imply for the future of the project and achieving this value by the project's end?

3. **Metric quality**: Do the comments on metrics indicate problems with their measurement, or a need to modify or further explain any metrics?

Respond ONLY with a valid JSON object with exactly these three keys: "trend_analysis", "future_outlook", "metric_quality".
PROMPT;

        return $this->call($prompt);
    }

    public function analyzeCrossCutting(Checkpoint $checkpoint): array
    {
        $allMetrics = $this->buildAllMetricsHistory($checkpoint);
        $charter = $checkpoint->getProject()->getCharter() ?? 'No project charter provided.';

        $prompt = <<<PROMPT
You are an expert scientific project analyst. Analyze all metrics across all project values.

## Project Charter
{$charter}

## All Metrics — History Across Checkpoints
{$allMetrics}

## Current Checkpoint
Date: {$checkpoint->getDate()->format('d M Y')}
Notes: {$checkpoint->getNotes()}

Please answer the following five questions. Be specific, concise, and evidence-based. Each answer should be 2-4 sentences.

1. **Contradictions**: Do you notice any contradictions or inconsistencies in the metric values? Are there metrics pointing in conflicting directions?

2. **Scientific value**: What do the current metric values imply for the scientific value of this project?

3. **Practical value**: What do the current metric values imply for the practical/applied value of this project?

4. **Team collaboration**: What do the current metric values imply for the quality of team collaboration?

5. **PM satisfaction**: What do the current metric values imply for the project manager's satisfaction with the project's progress?

Respond ONLY with a valid JSON object with exactly these five keys: "contradictions", "scientific_value", "practical_value", "team_collaboration", "pm_satisfaction".
PROMPT;

        return $this->call($prompt);
    }

    private function buildMetricHistory(Checkpoint $currentCheckpoint, ProjectValue $value): string
    {
        $project = $currentCheckpoint->getProject();
        $lines = [];

        foreach ($project->getCheckpoints() as $cp) {
            $cpLines = ["### Checkpoint: {$cp->getTitle()} ({$cp->getDate()->format('d M Y')})"];
            $hasData = false;

            foreach ($value->getMetrics() as $metric) {
                if (!$metric->isActive()) {
                    continue;
                }
                foreach ($cp->getMetricEntries() as $entry) {
                    if ($entry->getMetric()->getId() === $metric->getId()) {
                        $val = $entry->getValue() ?? 'N/A';
                        $unit = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                        $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                        $cpLines[] = "  - {$metric->getName()}: {$val}{$unit}{$comment}";
                        $hasData = true;
                    }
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
        $lines = [];

        foreach ($project->getValues() as $value) {
            $lines[] = "## Value: {$value->getName()}";

            foreach ($project->getCheckpoints() as $cp) {
                $cpLines = ["  ### {$cp->getTitle()} ({$cp->getDate()->format('d M Y')})"];
                $hasData = false;

                foreach ($value->getMetrics() as $metric) {
                    if (!$metric->isActive()) {
                        continue;
                    }
                    foreach ($cp->getMetricEntries() as $entry) {
                        if ($entry->getMetric()->getId() === $metric->getId()) {
                            $val = $entry->getValue() ?? 'N/A';
                            $unit = $metric->getUnit() ? " {$metric->getUnit()}" : '';
                            $comment = $entry->getComment() ? " — \"{$entry->getComment()}\"" : '';
                            $cpLines[] = "    - {$metric->getName()}: {$val}{$unit}{$comment}";
                            $hasData = true;
                        }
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

    private function call(string $prompt): array
    {
        $response = $this->httpClient->request('POST', self::API_URL, [
            'headers' => [
                'x-api-key'         => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'json' => [
                'model'      => self::MODEL,
                'max_tokens' => 1024,
                'messages'   => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ],
        ]);

        $data = $response->toArray();
        $text = $data['content'][0]['text'] ?? '';

        // Extract JSON from response
        if (preg_match('/\{.*\}/s', $text, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        throw new \RuntimeException("Claude returned non-JSON response: {$text}");
    }
}
