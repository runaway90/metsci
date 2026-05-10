<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Repository\ProjectRepository;
use App\Repository\UserRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class ArticleFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private ProjectRepository $projectRepo,
        private UserRepository    $userRepo,
    ) {}

    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    public function load(ObjectManager $em): void
    {
        $admin      = $this->userRepo->findOneBy(['email' => 'admin@metsci.local']);
        $researcher = $this->userRepo->findOneBy(['email' => 'researcher@metsci.local']);
        $projects   = $this->projectRepo->findAll();

        if (!$admin || empty($projects)) {
            return;
        }

        $articles = [
            [
                'project' => 0,
                'author'  => $admin,
                'status'  => Article::STATUS_PUBLISHED,
                'publishedAt' => new \DateTimeImmutable('-30 days'),
                'title'   => 'Q1 Progress Report: Key Findings and Next Steps',
                'excerpt' => 'A summary of achievements, risks identified, and priorities for the coming quarter based on the latest checkpoint data.',
                'content' => <<<TEXT
                This report summarises the outcome of our Q1 checkpoint review and the AI analysis conducted on 14 March 2025.

                ## Highlights

                The project is tracking within expected parameters across all primary values. Quantitative metrics show a 12% improvement over the previous checkpoint, with particularly strong results in the stakeholder engagement dimension.

                ## Risks Identified

                The AI cross-cutting analysis flagged a potential plateauing trend in the core performance metric. While still within the acceptable range, the rate of improvement has slowed compared to Q4 last year. We are monitoring this closely and have scheduled an interim review in week 6.

                ## Next Steps

                1. Conduct targeted experiments to address the performance plateau
                2. Update the project charter to reflect revised timeline for milestone 3
                3. Submit interim findings to the advisory board by end of April

                Full checkpoint data and AI analysis are available in the MetSci dashboard.
                TEXT,
            ],
            [
                'project' => 0,
                'author'  => $admin,
                'status'  => Article::STATUS_PUBLISHED,
                'publishedAt' => new \DateTimeImmutable('-12 days'),
                'title'   => 'Milestone 2 Achieved — Below-Threshold Demonstration',
                'excerpt' => 'The team has successfully demonstrated performance below the error threshold, a major scientific milestone.',
                'content' => <<<TEXT
                We are pleased to announce that the project has reached Milestone 2: below-threshold demonstration of the primary performance metric.

                ## What This Means

                Crossing the threshold is a critical proof point that the approach is viable at the current scale. The result was confirmed independently by two team members using separate measurement protocols, ruling out systematic error.

                ## Supporting Data

                The latest MetSci checkpoint (28 Feb 2025) captured the decisive measurement. Key values:

                - Primary metric: 4.1 × 10⁻⁴ (target: < 5 × 10⁻⁴) ✓
                - Coherence time: 168 µs (up from 95 µs at project start)
                - Gate fidelity: 99.6%

                ## Publication

                A manuscript describing these results has been submitted to Nature Physics and is currently under peer review. We expect a decision within 8–10 weeks.

                ## Acknowledgements

                This achievement reflects 18 months of sustained effort from the entire team. Special thanks to the fabrication group for consistently delivering within spec under significant time pressure.
                TEXT,
            ],
            [
                'project' => 1,
                'author'  => $researcher ?? $admin,
                'status'  => Article::STATUS_PUBLISHED,
                'publishedAt' => new \DateTimeImmutable('-45 days'),
                'title'   => 'Dataset Release: Version 1.0 Now Available',
                'excerpt' => 'The project dataset is now publicly available for download. This post explains what is included and how to access it.',
                'content' => <<<TEXT
                We have released version 1.0 of the project dataset, available via the institutional data repository.

                ## What Is Included

                The v1.0 dataset contains:
                - Raw measurement files (HDF5 format, ~2.3 GB)
                - Pre-processed CSV exports for common analysis workflows
                - Calibration data and uncertainty estimates
                - Example Jupyter notebooks demonstrating key analyses

                ## Access

                The dataset is published under a CC BY 4.0 licence. No registration is required. To cite the dataset in your work, please use the following reference:

                > Mitchell et al. (2025). Project dataset v1.0. MetSci Data Repository. https://doi.org/10.XXXX/metsci.2025.001

                ## Early Adoption

                Within the first two weeks of release, the dataset has been downloaded 342 times. We welcome feedback from the community on data format, documentation gaps, or analysis questions.
                TEXT,
            ],
            [
                'project' => 1,
                'author'  => $researcher ?? $admin,
                'status'  => Article::STATUS_DRAFT,
                'publishedAt' => null,
                'title'   => 'Mid-Project Review: Lessons Learned',
                'excerpt' => 'An internal reflection on what has worked well and what we would do differently at the halfway point.',
                'content' => <<<TEXT
                [DRAFT — pending review by PI before publication]

                This article reflects on the first half of the project from the team's perspective. It is intended for an internal audience but may be adapted for the project blog once finalised.

                ## What Has Worked Well

                - Weekly checkpoint cadence in MetSci has kept the team aligned without adding meeting overhead
                - Early investment in tooling (automated calibration scripts) paid dividends in months 4–6
                - Clear value definitions at project start made the AI analysis results immediately actionable

                ## What We Would Do Differently

                - We underestimated the time required for the first fabrication run by ~3 weeks
                - The initial metric definitions were too broad; we had to refine them at checkpoint 3, which created a data continuity challenge
                - Communication with the external advisory board could have been more structured in Q1

                ## Looking Ahead

                With 8 months remaining, the primary risk is the timeline for peer review. We have built a 6-week buffer into the schedule; if the first submission is rejected, a single revision cycle should still allow us to meet the publication milestone.
                TEXT,
            ],
            [
                'project' => min(2, count($projects) - 1),
                'author'  => $admin,
                'status'  => Article::STATUS_PUBLISHED,
                'publishedAt' => new \DateTimeImmutable('-7 days'),
                'title'   => 'AI Analysis Spotlight: Cross-Cutting Trends Across Checkpoints',
                'excerpt' => 'A deep dive into the AI-generated cross-cutting analysis and what the identified trends mean for project direction.',
                'content' => <<<TEXT
                Following the latest checkpoint review, the MetSci AI engine generated a cross-cutting analysis that surfaced several trends worth highlighting to the wider team and stakeholders.

                ## Convergence of Performance and Engagement

                The AI identified a strong positive correlation between the technical performance metric and stakeholder engagement score — something that was not apparent when looking at each value in isolation. As performance milestones are reached and communicated, engagement scores follow with a lag of approximately 6–8 weeks. This suggests that communication cadence is more important than communication volume.

                ## Forecasting Risk

                The model flagged a potential divergence in two secondary metrics over the next two checkpoint periods if current trends continue. Specifically:

                - Resource utilisation is trending 8% above baseline, which may constrain capacity in Q3
                - External dependency resolution is behind the expected curve by ~2 weeks

                Neither issue is critical individually, but their combination warrants attention in the upcoming sprint planning session.

                ## Recommended Actions

                Based on the AI recommendations and our own review:

                1. Schedule a focused session on resource allocation before the next checkpoint
                2. Escalate the external dependency issue to the project board
                3. Prepare a stakeholder communication to coincide with the next milestone (expected in 3 weeks)

                The full AI analysis, including confidence intervals and the underlying data, is available in MetSci.
                TEXT,
            ],
            [
                'project' => min(2, count($projects) - 1),
                'author'  => $researcher ?? $admin,
                'status'  => Article::STATUS_DRAFT,
                'publishedAt' => null,
                'title'   => 'Conference Abstract — International Symposium Submission',
                'excerpt' => 'Draft abstract for the upcoming symposium. Feedback welcome before the 15 May submission deadline.',
                'content' => <<<TEXT
                [DRAFT — abstract for International Symposium on Applied Measurement Science, due 15 May 2025]

                **Title:** Longitudinal Performance Tracking in Complex Research Projects Using AI-Augmented Checkpoint Analysis

                **Authors:** Mitchell S., Carter J., et al.

                **Abstract:**

                Effective monitoring of multidimensional research projects requires systematic approaches to capturing, structuring, and interpreting performance data across time. We present a methodology for longitudinal checkpoint-based tracking that combines structured quantitative metrics with AI-generated narrative analysis, implemented in the MetSci platform.

                Over an 18-month period, four projects across distinct research domains were tracked using 2–4 performance values per project, each decomposed into 3–6 quantitative metrics. Checkpoint intervals of 6–10 weeks generated a dataset of 47 checkpoints and 312 metric entries. AI analysis (Claude 3.5 Sonnet) provided per-value assessments and cross-cutting synthesis at each checkpoint, generating 188 structured analysis documents.

                We report on inter-checkpoint consistency of AI assessments, the predictive validity of AI-flagged risks, and qualitative feedback from project teams on the utility of the cross-cutting analysis format. Preliminary results suggest that AI-generated cross-cutting analysis identified actionable risks 3.2 checkpoints earlier on average than conventional reporting methods.

                **Keywords:** research project monitoring, AI analysis, performance metrics, checkpoint methodology
                TEXT,
            ],
        ];

        foreach ($articles as $data) {
            $projectIndex = $data['project'];
            if (!isset($projects[$projectIndex])) {
                continue;
            }

            $article = new Article();
            $article->setProject($projects[$projectIndex]);
            $article->setAuthor($data['author']);
            $article->setTitle(trim($data['title']));
            $article->setExcerpt($data['excerpt']);
            $article->setContent(trim($data['content']));
            $article->setStatus($data['status']);
            if ($data['publishedAt']) {
                $article->setPublishedAt($data['publishedAt']);
            }

            $em->persist($article);
        }

        $em->flush();
    }
}
