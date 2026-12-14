<?php

namespace App\Service;

use App\Entity\Checkpoint;
use App\Entity\Project;
use App\Enum\AiAnalysisStatus;
use App\Enum\AiAnalysisType;

class PublisherAiService
{
    public function __construct(private AnthropicClient $anthropic) {}

    public function generateScienceArticle(Project $project): array
    {
        $title      = $project->getTitle();
        $charter    = $project->getCharter() ?? 'No charter provided.';
        $history    = $this->buildCheckpointHistory($project);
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

        return $this->anthropic->call($prompt, 4000);
    }

    public function generateSocialPost(Project $project, ?Checkpoint $checkpoint = null): string
    {
        if (!$checkpoint) {
            $checkpoint = $project->getCheckpoints()->last() ?: null;
        }

        $cpBlock = 'No checkpoint data available.';
        if ($checkpoint) {
            $lines = ["## Checkpoint: {$checkpoint->getTitle()} ({$checkpoint->getDate()->format('d M Y')})"];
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
                if ($analysis->getStatus() === AiAnalysisStatus::Done->value && $analysis->getResult()) {
                    $result = $analysis->getResult();
                    if ($analysis->getType() === AiAnalysisType::CrossCutting->value && isset($result['scientific_value'])) {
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

        $result = $this->anthropic->call($prompt, 600);
        return $result['content'] ?? '';
    }

    private function buildCheckpointHistory(Project $project): string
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
                if ($analysis->getStatus() !== AiAnalysisStatus::Done->value || !$analysis->getResult()) {
                    continue;
                }
                $result  = $analysis->getResult();
                $cpTitle = $cp->getTitle();

                if ($analysis->getType() === AiAnalysisType::CrossCutting->value) {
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
