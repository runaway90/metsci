<?php

namespace App\Service;

final class PromptDefaults
{
    public const PER_VALUE = <<<'PROMPT'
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

    public const METRIC = <<<'PROMPT'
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

    public const TRENDS = <<<'PROMPT'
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

    public const CROSS_CUTTING = <<<'PROMPT'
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

    public const COMPARISON = <<<'PROMPT'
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
}
