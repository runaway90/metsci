<?php

namespace App\DataFixtures;

use App\Entity\Checkpoint;
use App\Entity\Metric;
use App\Entity\MetricCatalog;
use App\Entity\MetricEntry;
use App\Entity\Project;
use App\Entity\ProjectValue;
use App\Entity\Unit;
use App\Entity\User;
use App\Entity\ValueCatalog;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
    ) {}

    public function load(ObjectManager $em): void
    {
        // --- Users ---
        $admin = new User();
        $admin->setEmail('admin@metsci.local');
        $admin->setFullName('Dr. Sarah Mitchell');
        $admin->setPassword($this->hasher->hashPassword($admin, 'password123'));
        $admin->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $em->persist($admin);

        $researcher = new User();
        $researcher->setEmail('researcher@metsci.local');
        $researcher->setFullName('Prof. James Carter');
        $researcher->setPassword($this->hasher->hashPassword($researcher, 'password123'));
        $em->persist($researcher);

        // --- Units ---
        $unitsData = [
            ['count',      'Number of items or occurrences'],
            ['%',          'Percentage (0–100)'],
            ['1-10',       'Subjective score on a 1 to 10 scale'],
            ['score',      'Generic composite score'],
            ['days',       'Number of calendar days'],
            ['months',     'Number of calendar months'],
            ['TRL 1-9',    'Technology Readiness Level'],
            ['per month',  'Frequency per calendar month'],
            ['$K',         'Thousands of US dollars'],
            ['h-index',    'Hirsch index (publication impact)'],
            ['citations',  'Number of citations'],
            ['RMSE',       'Root Mean Square Error'],
            ['°C',         'Degrees Celsius'],
            ['ratio',      'Dimensionless ratio'],
            ['index',      'Composite index value'],
            ['FTE',        'Full-time equivalent staff'],
            ['hours',      'Number of hours'],
            ['Cohen\'s κ', 'Inter-rater reliability coefficient'],
            ['0-100',      'Percentage-style score 0 to 100'],
            ['0-4',        'FAIR data score 0 to 4'],
        ];

        foreach ($unitsData as [$name, $desc]) {
            $unit = new Unit();
            $unit->setName($name);
            $unit->setDescription($desc);
            $unit->setIsSystem(true);
            $em->persist($unit);
        }

        // --- Value Catalog ---
        $valueCatalogData = [
            ['Scientific contribution',      'Impact on the scientific community and advancement of knowledge'],
            ['Practical applicability',      'Real-world usability and potential for implementation'],
            ['Team collaboration quality',   'Effectiveness of teamwork and communication within the project'],
            ['Project manager satisfaction', 'Overall satisfaction of the PM with project progress'],
            ['Data quality',                 'Accuracy, completeness, and reliability of collected data'],
            ['Innovation level',             'Degree of novelty and creative approaches in the project'],
            ['Resource efficiency',          'Optimal use of budget, time, and human resources'],
            ['Stakeholder engagement',       'Level of involvement and satisfaction of key stakeholders'],
        ];

        $valueCatalog = [];
        foreach ($valueCatalogData as [$name, $desc]) {
            $v = new ValueCatalog();
            $v->setName($name);
            $v->setDescription($desc);
            $v->setIsSystem(true);
            $em->persist($v);
            $valueCatalog[$name] = $v;
        }

        // --- Metric Catalog ---
        $metricCatalogData = [
            ['Publications count',         'count',     'Number of papers published or submitted',            'Scientific contribution'],
            ['Citation index',             'index',     'H-index or citation count of the project output',    'Scientific contribution'],
            ['Conference presentations',   'count',     'Number of presentations at conferences',             'Scientific contribution'],
            ['Prototype readiness level',  'TRL 1-9',   'Technology readiness level of prototypes',           'Practical applicability'],
            ['Industry partners engaged',  'count',     'Number of industry partners involved',               'Practical applicability'],
            ['Pilot deployments',          'count',     'Number of pilot deployments completed',              'Practical applicability'],
            ['Team meeting frequency',     'per month', 'Number of team meetings held per month',             'Team collaboration quality'],
            ['Task completion rate',       '%',         'Percentage of planned tasks completed on time',      'Team collaboration quality'],
            ['Team satisfaction score',    '1-10',      'Average team satisfaction from surveys',             'Team collaboration quality'],
            ['PM satisfaction score',      '1-10',      'Project manager self-reported satisfaction',         'Project manager satisfaction'],
            ['Milestone achievement rate', '%',         'Percentage of milestones achieved on schedule',      'Project manager satisfaction'],
            ['Data completeness',          '%',         'Percentage of expected data collected',              'Data quality'],
            ['Data validation errors',     'count',     'Number of validation errors found in datasets',      'Data quality'],
            ['Novel methods introduced',   'count',     'Number of new methods or techniques applied',        'Innovation level'],
            ['Patent applications',        'count',     'Number of patents filed',                            'Innovation level'],
            ['Budget utilization',         '%',         'Percentage of budget spent vs. planned',             'Resource efficiency'],
            ['Schedule variance',          'days',      'Deviation from original project timeline',           'Resource efficiency'],
            ['Stakeholder meetings',       'count',     'Number of stakeholder meetings held',                'Stakeholder engagement'],
            ['Stakeholder satisfaction',   '1-10',      'Average satisfaction score from stakeholders',       'Stakeholder engagement'],
        ];

        foreach ($metricCatalogData as [$name, $unit, $desc, $valueFor]) {
            $m = new MetricCatalog();
            $m->setName($name);
            $m->setUnit($unit);
            $m->setDescription($desc);
            $m->setIsSystem(true);
            if (isset($valueCatalog[$valueFor])) {
                $m->setSuggestedFor($valueCatalog[$valueFor]);
            }
            $em->persist($m);
        }

        // --- Project 1: AI Drug Discovery ---
        $project1 = new Project();
        $project1->setTitle('AI-Assisted Drug Discovery for Antibiotic Resistance');
        $project1->setDescription('Developing ML models to identify novel antibiotic compounds against resistant bacteria.');
        $project1->setCharter(
            "Background:\n" .
            "Antibiotic resistance is one of the most pressing global health challenges. This project leverages " .
            "artificial intelligence to accelerate the discovery of novel antibiotic compounds effective against " .
            "multidrug-resistant bacteria.\n\n" .
            "Research Questions:\n" .
            "1. Can ML models reliably predict antibiotic activity of novel compounds?\n" .
            "2. What molecular features correlate most strongly with antibacterial efficacy?\n" .
            "3. How does AI-predicted efficacy compare to experimental results?\n\n" .
            "Methodology:\n" .
            "- Dataset collection from public chemical databases (ChEMBL, PubChem)\n" .
            "- Graph neural network training on molecular structures\n" .
            "- Wet lab validation of top-ranked candidates\n" .
            "- Iterative model refinement based on experimental feedback\n\n" .
            "Expected Outcomes:\n" .
            "- At least 3 peer-reviewed publications\n" .
            "- Open-source ML pipeline for antibiotic discovery\n" .
            "- 5-10 validated candidate compounds for further development"
        );
        $project1->setManager($admin);
        $project1->setStatus('active');
        $project1->setStartDate(new \DateTimeImmutable('2025-01-15'));
        $project1->setEndDate(new \DateTimeImmutable('2026-12-31'));
        $em->persist($project1);

        $pv1_sci    = $this->addValue($em, $project1, 'Scientific contribution', 'Impact through publications and novel methodology');
        $pv1_sci_m1  = $this->addMetric($em, $pv1_sci, 'Publications count', 'count');
        $pv1_sci_m2  = $this->addMetric($em, $pv1_sci, 'Conference presentations', 'count');
        $pv1_sci_m3  = $this->addMetric($em, $pv1_sci, 'Novel methods introduced', 'count');

        $pv1_prac   = $this->addValue($em, $project1, 'Practical applicability', 'Readiness for pharmaceutical industry adoption');
        $pv1_prac_m1 = $this->addMetric($em, $pv1_prac, 'Prototype readiness level', 'TRL 1-9');
        $pv1_prac_m2 = $this->addMetric($em, $pv1_prac, 'Validated candidate compounds', 'count');

        $pv1_team   = $this->addValue($em, $project1, 'Team collaboration quality', 'Cross-disciplinary team effectiveness');
        $pv1_team_m1 = $this->addMetric($em, $pv1_team, 'Task completion rate', '%');
        $pv1_team_m2 = $this->addMetric($em, $pv1_team, 'Team satisfaction score', '1-10');

        $cp1 = $this->addCheckpoint($em, $project1, 'Q1 Review', '2025-04-15',
            "Initial data pipeline completed. Dataset of 2.3M compounds collected from ChEMBL. " .
            "First GNN model trained with 78% accuracy on validation set. " .
            "Team integration challenges — wet lab and ML teams need better sync protocols."
        );
        $this->addEntry($em, $cp1, $pv1_sci_m1,  '0',   'First paper draft in progress');
        $this->addEntry($em, $cp1, $pv1_sci_m2,  '1',   'Presented preliminary results at ICML workshop');
        $this->addEntry($em, $cp1, $pv1_sci_m3,  '2',   'New graph attention mechanism + custom molecular fingerprinting');
        $this->addEntry($em, $cp1, $pv1_prac_m1, '2',   'TRL 2 — technology concept formulated');
        $this->addEntry($em, $cp1, $pv1_prac_m2, '0',   'Experimental validation not started yet');
        $this->addEntry($em, $cp1, $pv1_team_m1, '71',  'Several tasks delayed due to data access issues');
        $this->addEntry($em, $cp1, $pv1_team_m2, '6.8', 'Survey conducted with 8 team members');

        $cp2 = $this->addCheckpoint($em, $project1, 'Mid-Year Review', '2025-07-10',
            "Model performance improved significantly after architecture revision. " .
            "First batch of 50 compounds sent to wet lab for testing. " .
            "Team dynamics improved after introduction of weekly sync meetings. " .
            "Budget on track — 47% utilized at midpoint."
        );
        $this->addEntry($em, $cp2, $pv1_sci_m1,  '1',   'Paper submitted to Nature Chemical Biology');
        $this->addEntry($em, $cp2, $pv1_sci_m2,  '2',   'Full talk at EuroML conference');
        $this->addEntry($em, $cp2, $pv1_sci_m3,  '3',   'Added transfer learning component');
        $this->addEntry($em, $cp2, $pv1_prac_m1, '3',   'TRL 3 — experimental proof of concept');
        $this->addEntry($em, $cp2, $pv1_prac_m2, '3',   '3 compounds showed activity in preliminary assays');
        $this->addEntry($em, $cp2, $pv1_team_m1, '88',  'Strong improvement after process changes');
        $this->addEntry($em, $cp2, $pv1_team_m2, '8.1', 'Morale boost after first positive experimental results');

        // per-metric AI analysis for project 1
        $pv1_sci_m1->setMetricAnalysis([
            'trend'    => 'Publications count grew from 0 to 2 over three checkpoints, reflecting the progression from data collection to active dissemination. The trajectory is consistent and on pace to exceed the 3-publication target.',
            'forecast' => 'With one more paper submitted and an industry partnership materialising, 3–4 publications are achievable by project end. The pace suggests no bottleneck in the writing pipeline.',
            'action'   => 'Submit the second JACS paper promptly and initiate preparation of a third manuscript focusing on the validated compound series to capitalise on current momentum.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:14:00'));

        $pv1_sci_m3->setMetricAnalysis([
            'trend'    => 'Novel methods introduced has grown steadily from 2 to 4, indicating continuous methodological innovation. Each checkpoint added a meaningful technical contribution rather than incremental refinements.',
            'forecast' => 'The innovation rate is healthy and sustainable; expect 1–2 additional novel components before project close, likely around uncertainty quantification improvements and multi-target generalisation.',
            'action'   => 'Document each novel method as a standalone contribution suitable for a methods paper or software note, which would increase publication count without significant extra effort.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:15:00'));

        $pv1_prac_m1->setMetricAnalysis([
            'trend'    => 'TRL advanced from 2 to 4 across three checkpoints — a solid two-level jump in nine months, moving from concept to laboratory validation. The pace is above average for ML-based drug discovery projects.',
            'forecast' => 'Reaching TRL 5 (relevant environment validation) within the next checkpoint is realistic given the active PharmaCorp interest and the 7 confirmed candidate compounds.',
            'action'   => 'Formalise the joint validation protocol with PharmaCorp to ensure next lab tests qualify as a relevant-environment demonstration, which would unlock TRL 5 designation.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:16:00'));

        $pv1_prac_m2->setMetricAnalysis([
            'trend'    => 'Validated candidate compounds jumped from 0 to 7 over the project, with the major breakthrough occurring in Q3. The exponential nature of this growth reflects the model\'s improving predictive power.',
            'forecast' => 'If the current experimental throughput is maintained, 12–15 validated candidates are achievable by project end, well above the stated target of 5–10.',
            'action'   => 'Prioritise the top 3 compounds for deeper MIC profiling and toxicity screening to move them toward pre-clinical readiness, while continuing to screen the next ML-ranked batch.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:17:00'));

        $pv1_team_m1->setMetricAnalysis([
            'trend'    => 'Task completion rate improved dramatically from 71% to 93%, with the largest single-period gain (+17pp) occurring after introduction of weekly sync meetings. This is a strong positive trend.',
            'forecast' => 'Sustaining above 90% is realistic given the established rhythm. A slight dip is possible if the team expands due to the PharmaCorp partnership, but should recover within one checkpoint.',
            'action'   => 'Codify the current sync protocol into a formal team agreement to preserve it during any team scaling, and add a lightweight retrospective to the weekly cadence.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:18:00'));

        $pv1_team_m2->setMetricAnalysis([
            'trend'    => 'Team satisfaction rose consistently from 6.8 to 9.0 — a 2.2-point improvement strongly correlated with the first positive experimental results in Q2 and the breakthrough in Q3. Morale is at project high.',
            'forecast' => 'Scores above 8.5 are typically self-reinforcing; the team is likely to remain highly satisfied provided the discovery momentum continues. Risk of a dip if patent/IP negotiations create internal friction.',
            'action'   => 'Proactively address IP attribution before formal PharmaCorp negotiations to prevent satisfaction dips. Celebrate the Q3 breakthrough with a team event to cement the high morale.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:19:00'));

        $project1->setTrendsAnalysis([
            'key_trends'          => 'All metrics are trending positively. Task completion improved from 71% to 93%, validated compounds grew from 0 to 7, and TRL advanced by two levels in nine months. The strongest trend is the compound validation pipeline, which accelerated sharply in Q3 after model refinement.',
            'concerns'            => 'No critical concerns at this stage. The only area requiring attention is the nascent industry partnership — if PharmaCorp negotiations stall or create IP ambiguity, it could dampen team satisfaction and slow the practical applicability trajectory.',
            'recommendations'     => 'Focus the next period on deepening wet-lab validation of the top 3 compounds and preparing the third publication. Formalise the PharmaCorp MOU before the Q4 checkpoint to de-risk the practical value stream.',
            'overall_assessment'  => 'The project is in excellent health. Scientific and practical metrics both outperform initial targets at the three-quarter mark, team performance is at project high, and a clear commercialisation pathway has emerged. The project is on track for a high-impact close.',
        ])->setTrendsAnalyzedAt(new \DateTimeImmutable('2025-10-09 09:20:00'));

        $cp3 = $this->addCheckpoint($em, $project1, 'Q3 Review', '2025-10-08',
            "Major breakthrough: 7 compounds confirmed active against E. coli resistant strains. " .
            "First paper accepted. Patent application filed for lead compound series. " .
            "Industry partner (PharmaCorp) expressed interest in licensing."
        );
        $this->addEntry($em, $cp3, $pv1_sci_m1,  '2',   'Second paper submitted to JACS');
        $this->addEntry($em, $cp3, $pv1_sci_m2,  '4',   'Keynote at Drug Discovery Summit');
        $this->addEntry($em, $cp3, $pv1_sci_m3,  '4',   'Ensemble approach + uncertainty quantification added');
        $this->addEntry($em, $cp3, $pv1_prac_m1, '4',   'TRL 4 — validated in lab environment');
        $this->addEntry($em, $cp3, $pv1_prac_m2, '7',   '7 active compounds confirmed');
        $this->addEntry($em, $cp3, $pv1_team_m1, '93',  'Team in excellent rhythm');
        $this->addEntry($em, $cp3, $pv1_team_m2, '9.0', 'Breakthrough boosted team morale significantly');

        // --- Project 2: Climate Modeling ---
        $project2 = new Project();
        $project2->setTitle('High-Resolution Regional Climate Modeling for Central Europe');
        $project2->setDescription('Improving precipitation and temperature forecasting using ensemble downscaling methods.');
        $project2->setCharter(
            "Background:\n" .
            "Existing global climate models lack spatial resolution for accurate regional planning. " .
            "This project develops high-resolution downscaling methods tailored for Central European geography.\n\n" .
            "Research Questions:\n" .
            "1. Can ensemble methods reduce forecast uncertainty below 15% for seasonal predictions?\n" .
            "2. What are the primary drivers of forecast error in mountainous terrain?\n\n" .
            "Methodology:\n" .
            "- Statistical and dynamical downscaling comparison\n" .
            "- Integration with ERA5 reanalysis data\n" .
            "- Validation against 50-year historical station data\n\n" .
            "Expected Outcomes:\n" .
            "- Open dataset of downscaled climate projections 2025-2100\n" .
            "- Policy recommendations for regional adaptation planning"
        );
        $project2->setManager($researcher);
        $project2->setStatus('active');
        $project2->setStartDate(new \DateTimeImmutable('2025-03-01'));
        $project2->setEndDate(new \DateTimeImmutable('2027-02-28'));
        $em->persist($project2);

        $pv2_sci    = $this->addValue($em, $project2, 'Scientific contribution', null);
        $pv2_sci_m1  = $this->addMetric($em, $pv2_sci, 'Publications count', 'count');
        $pv2_sci_m2  = $this->addMetric($em, $pv2_sci, 'Dataset downloads', 'count');

        $pv2_data   = $this->addValue($em, $project2, 'Data quality', 'Accuracy of forecasting models');
        $pv2_data_m1 = $this->addMetric($em, $pv2_data, 'Forecast accuracy (RMSE)', '°C');
        $pv2_data_m2 = $this->addMetric($em, $pv2_data, 'Bias reduction vs. baseline', '%');

        $pv2_res    = $this->addValue($em, $project2, 'Resource efficiency', null);
        $pv2_res_m1  = $this->addMetric($em, $pv2_res, 'Budget utilization', '%');
        $pv2_res_m2  = $this->addMetric($em, $pv2_res, 'Schedule variance', 'days');

        $cp4 = $this->addCheckpoint($em, $project2, 'Initial Setup Review', '2025-05-20',
            "Compute cluster configured. ERA5 data ingestion pipeline operational. " .
            "Baseline model running with RMSE of 2.8°C — target is below 1.5°C."
        );
        $this->addEntry($em, $cp4, $pv2_sci_m1,  '0',   null);
        $this->addEntry($em, $cp4, $pv2_sci_m2,  '0',   'Dataset not yet published');
        $this->addEntry($em, $cp4, $pv2_data_m1, '2.8', 'Baseline — significant room for improvement');
        $this->addEntry($em, $cp4, $pv2_data_m2, '0',   'No improvement over baseline yet');
        $this->addEntry($em, $cp4, $pv2_res_m1,  '22',  'Early stage — mostly setup costs');
        $this->addEntry($em, $cp4, $pv2_res_m2,  '0',   'On schedule');

        $cp5 = $this->addCheckpoint($em, $project2, 'Q2 Progress', '2025-08-15',
            "Ensemble of 12 models running. Significant bias reduction achieved in lowland regions. " .
            "Mountain terrain still problematic — additional orographic parameterization needed."
        );
        $this->addEntry($em, $cp5, $pv2_sci_m1,  '1',   'Pre-print submitted to arXiv');
        $this->addEntry($em, $cp5, $pv2_sci_m2,  '340', 'Pre-print data repository');
        $this->addEntry($em, $cp5, $pv2_data_m1, '1.9', 'Good progress, lowland accuracy much improved');
        $this->addEntry($em, $cp5, $pv2_data_m2, '32',  'Substantial bias reduction in most regions');
        $this->addEntry($em, $cp5, $pv2_res_m1,  '51',  'Slightly over mid-point budget');
        $this->addEntry($em, $cp5, $pv2_res_m2,  '5',   'Minor delay due to HPC maintenance');

        // --- Project 2: no metric-level AI seeds (only 2 checkpoints, lighter project) ---

        // --- Project 3: Neuromorphic Computing (admin) ---
        $project3 = new Project();
        $project3->setTitle('Neuromorphic Computing for Real-Time Edge Inference');
        $project3->setDescription('Designing spiking neural network architectures for ultra-low-power inference on edge devices.');
        $project3->setCharter(
            "Background:\n" .
            "Conventional deep learning inference on edge devices remains power-prohibitive. " .
            "This project investigates spiking neural networks (SNNs) on neuromorphic hardware " .
            "(Intel Loihi 2, SpiNNaker) as an alternative to GPU-based inference.\n\n" .
            "Research Questions:\n" .
            "1. Can SNNs match 90% of CNN accuracy at <5% of the energy consumption?\n" .
            "2. What spike-encoding schemes best preserve temporal features in sensor data?\n" .
            "3. How does on-chip learning (STDP) compare to offline-trained weight transfer?\n\n" .
            "Methodology:\n" .
            "- Benchmark suite across keyword spotting, gesture recognition, anomaly detection\n" .
            "- Hardware-in-the-loop evaluation on Loihi 2 dev kits\n" .
            "- Comparative analysis: SNN vs. quantized CNN vs. binary neural network\n\n" .
            "Expected Outcomes:\n" .
            "- Open-source SNN training framework compatible with neuromorphic backends\n" .
            "- 2+ publications on energy-accuracy tradeoffs\n" .
            "- Prototype deployment on wearable sensor node"
        );
        $project3->setManager($admin);
        $project3->setStatus('active');
        $project3->setStartDate(new \DateTimeImmutable('2025-06-01'));
        $project3->setEndDate(new \DateTimeImmutable('2027-05-31'));
        $em->persist($project3);

        $pv3_sci   = $this->addValue($em, $project3, 'Scientific contribution', 'Publications and community impact');
        $pv3_sci_m1 = $this->addMetric($em, $pv3_sci, 'Publications count', 'count');
        $pv3_sci_m2 = $this->addMetric($em, $pv3_sci, 'Conference presentations', 'count');
        $pv3_sci_m3 = $this->addMetric($em, $pv3_sci, 'Open-source repository stars', 'count');

        $pv3_perf  = $this->addValue($em, $project3, 'Technical performance', 'Accuracy vs. energy tradeoff');
        $pv3_perf_m1 = $this->addMetric($em, $pv3_perf, 'Accuracy vs. CNN baseline', '%');
        $pv3_perf_m2 = $this->addMetric($em, $pv3_perf, 'Energy reduction vs. GPU', '%');
        $pv3_perf_m3 = $this->addMetric($em, $pv3_perf, 'Inference latency', 'ms');

        $pv3_res   = $this->addValue($em, $project3, 'Resource efficiency', null);
        $pv3_res_m1 = $this->addMetric($em, $pv3_res, 'Budget utilization', '%');
        $pv3_res_m2 = $this->addMetric($em, $pv3_res, 'Milestone achievement rate', '%');

        $cp6 = $this->addCheckpoint($em, $project3, 'Kick-off & Baseline', '2025-08-20',
            "Hardware dev kits received and configured. Baseline CNN benchmarks established. " .
            "Initial SNN implementation in PyTorch + snnTorch achieves 81% accuracy on keyword spotting " .
            "vs. 93% CNN baseline. Energy profiling toolchain operational."
        );
        $this->addEntry($em, $cp6, $pv3_sci_m1,  '0',   'Paper outline drafted');
        $this->addEntry($em, $cp6, $pv3_sci_m2,  '0',   'Abstract submitted to NeurIPS workshop');
        $this->addEntry($em, $cp6, $pv3_sci_m3,  '12',  'Repo made public, early interest');
        $this->addEntry($em, $cp6, $pv3_perf_m1, '87',  '81/93 — gap closing with rate coding optimization');
        $this->addEntry($em, $cp6, $pv3_perf_m2, '61',  'Measured on keyword spotting task');
        $this->addEntry($em, $cp6, $pv3_perf_m3, '4.2', 'Loihi 2, single utterance');
        $this->addEntry($em, $cp6, $pv3_res_m1,  '18',  'Hardware and cloud costs');
        $this->addEntry($em, $cp6, $pv3_res_m2,  '80',  'One deliverable slipped — toolchain setup longer than planned');

        $cp7 = $this->addCheckpoint($em, $project3, 'Q1 2026 Review', '2026-02-14',
            "Temporal coding scheme significantly closed the accuracy gap. " .
            "Gesture recognition benchmark now within 3% of CNN. " .
            "First paper accepted at ICLR workshop. Collaboration with ETH Zürich neuromorphics group initiated."
        );
        $this->addEntry($em, $cp7, $pv3_sci_m1,  '1',   'ICLR workshop paper accepted');
        $this->addEntry($em, $cp7, $pv3_sci_m2,  '2',   'ICLR workshop + invited talk at NeurIPS');
        $this->addEntry($em, $cp7, $pv3_sci_m3,  '284', 'Growing traction after ICLR preprint');
        $this->addEntry($em, $cp7, $pv3_perf_m1, '96',  'Temporal coding + homeostatic plasticity');
        $this->addEntry($em, $cp7, $pv3_perf_m2, '78',  'Across all three benchmark tasks');
        $this->addEntry($em, $cp7, $pv3_perf_m3, '1.8', 'Latency halved via pipeline optimization');
        $this->addEntry($em, $cp7, $pv3_res_m1,  '44',  'On track');
        $this->addEntry($em, $cp7, $pv3_res_m2,  '92',  'Strong execution');

        // per-metric AI analysis for project 3
        $pv3_perf_m1->setMetricAnalysis([
            'trend'    => 'Accuracy vs. CNN baseline improved from 87% to 96% over two checkpoints — a 9-percentage-point gain driven by temporal coding and homeostatic plasticity. The gap to the 90% target has been closed and exceeded.',
            'forecast' => 'With the ETH Zürich collaboration providing additional theoretical grounding, accuracy is likely to stabilise at 96–98%. Further large gains will require architectural changes rather than tuning.',
            'action'   => 'Focus next efforts on the anomaly detection benchmark, which remains behind gesture recognition and keyword spotting, to achieve consistent 95%+ accuracy across all three tasks.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2026-02-15 10:00:00'));

        $pv3_perf_m2->setMetricAnalysis([
            'trend'    => 'Energy reduction vs. GPU grew from 61% to 78% across two checkpoints, reflecting hardware-level optimisations in spike routing and clock gating. The project target of >95% energy reduction over GPU is not yet met.',
            'forecast' => 'Reaching 90%+ is feasible in the next two checkpoints if the on-chip STDP learning results reduce the need for off-chip communication. Architectural co-design with Loihi 2 firmware team will be critical.',
            'action'   => 'Initiate a dedicated power profiling sprint to identify the top 3 energy sinks on Loihi 2 and prioritise firmware-level fixes in collaboration with the Intel neuromorphics team.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2026-02-15 10:01:00'));

        $pv3_perf_m3->setMetricAnalysis([
            'trend'    => 'Inference latency dropped from 4.2 ms to 1.8 ms — more than halved in one period via pipeline optimisation. This is a strong and largely unexpected gain that significantly improves the practical viability of the system.',
            'forecast' => 'Sub-millisecond latency is achievable with further pipeline depth and spike compression techniques. This would position the system competitively against quantised CNNs for real-time wearable applications.',
            'action'   => 'Profile the current bottleneck (likely synapse fan-in in the second layer) and prototype a compressed sparse spike representation to target <1 ms latency in the next checkpoint.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2026-02-15 10:02:00'));

        $pv3_sci_m3->setMetricAnalysis([
            'trend'    => 'Repository stars surged from 12 to 284 following the ICLR pre-print — a 24x increase in a single period. This exceptional growth signals strong community interest and growing mindshare in the neuromorphic ML community.',
            'forecast' => 'With the main ICLR paper acceptance and continued ETH collaboration visibility, 1 000+ stars by mid-2026 is realistic. Community contributions (PRs, issues) will likely accelerate framework development.',
            'action'   => 'Add a "Contributing" guide and a roadmap document to the repository to convert passive star-gazers into active contributors, reducing internal maintenance burden while growing community ownership.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2026-02-15 10:03:00'));

        $project3->setTrendsAnalysis([
            'key_trends'         => 'Technical performance metrics are the standout story: accuracy vs. CNN jumped from 87% to 96%, latency halved to 1.8 ms, and energy reduction reached 78%. Community traction exploded with a 24x increase in repository stars after the ICLR pre-print. Milestone execution tightened from 80% to 92%.',
            'concerns'           => 'Energy reduction (78%) remains below the 95% project target. Additionally, only 1 publication has been produced in 8 months against a target of 2+, though the pipeline appears healthy with multiple venues in progress.',
            'recommendations'    => 'Prioritise a dedicated energy profiling and optimisation sprint before the next checkpoint to close the gap to the 95% target. In parallel, convert the ICLR workshop paper into a full venue submission to accelerate the publication count.',
            'overall_assessment' => 'The project is technically ahead of schedule on the accuracy and latency axes, and has built unexpected community momentum. The primary risk is the energy reduction target; addressing it in the next period would put all metrics on track for a strong project close.',
        ])->setTrendsAnalyzedAt(new \DateTimeImmutable('2026-02-15 10:05:00'));

        // --- Project 4: Quantum Error Correction (admin, completed) ---
        $project4 = new Project();
        $project4->setTitle('Topological Quantum Error Correction on Superconducting Qubits');
        $project4->setDescription('Experimental implementation of surface codes on a 9-qubit superconducting processor.');
        $project4->setCharter(
            "Background:\n" .
            "Fault-tolerant quantum computing requires error correction overhead that current hardware " .
            "struggles to sustain. This project validated surface code implementation on a custom 9-qubit " .
            "processor and benchmarked logical error rates against theoretical thresholds.\n\n" .
            "Research Questions:\n" .
            "1. Can we achieve logical error rate below 10⁻³ with distance-3 surface code?\n" .
            "2. What are the dominant error channels and how do they evolve with cycle count?\n\n" .
            "Methodology:\n" .
            "- Superconducting transmon qubit fabrication (3 nm Josephson junctions)\n" .
            "- Real-time decoding with minimum-weight perfect matching\n" .
            "- Benchmarking at 10, 50, 100 error correction cycles\n\n" .
            "Expected Outcomes:\n" .
            "- Demonstration of below-threshold logical qubit\n" .
            "- Publication in Nature Physics or Physical Review Letters\n" .
            "- Dataset release for decoder benchmarking community"
        );
        $project4->setManager($admin);
        $project4->setStatus('done');
        $project4->setStartDate(new \DateTimeImmutable('2024-03-01'));
        $project4->setEndDate(new \DateTimeImmutable('2025-11-30'));
        $em->persist($project4);

        $pv4_sci   = $this->addValue($em, $project4, 'Scientific contribution', null);
        $pv4_sci_m1 = $this->addMetric($em, $pv4_sci, 'Publications count', 'count');
        $pv4_sci_m2 = $this->addMetric($em, $pv4_sci, 'Citation index', 'h-index');

        $pv4_tech  = $this->addValue($em, $project4, 'Technical performance', 'Qubit fidelity and error rates');
        $pv4_tech_m1 = $this->addMetric($em, $pv4_tech, 'Logical error rate', 'ratio');
        $pv4_tech_m2 = $this->addMetric($em, $pv4_tech, 'Physical gate fidelity', '%');
        $pv4_tech_m3 = $this->addMetric($em, $pv4_tech, 'Coherence time T2', 'μs');

        $pv4_impact = $this->addValue($em, $project4, 'Stakeholder engagement', 'Industry and community reach');
        $pv4_impact_m1 = $this->addMetric($em, $pv4_impact, 'Dataset downloads', 'count');
        $pv4_impact_m2 = $this->addMetric($em, $pv4_impact, 'Industry partners engaged', 'count');

        $cp8 = $this->addCheckpoint($em, $project4, 'Fabrication Complete', '2024-07-10',
            "9-qubit processor fabricated and cooled to 15 mK. Initial characterisation: " .
            "average T1=180μs, T2=95μs. Gate fidelity 99.1% single-qubit, 98.3% two-qubit (CZ). " .
            "Surface code syndrome extraction circuit validated in simulation."
        );
        $this->addEntry($em, $cp8, $pv4_sci_m1,   '0',       'Two papers in preparation');
        $this->addEntry($em, $cp8, $pv4_sci_m2,   '0',       null);
        $this->addEntry($em, $cp8, $pv4_tech_m1,  '0.0082',  'Distance-3, 10 cycles — above threshold');
        $this->addEntry($em, $cp8, $pv4_tech_m2,  '99.1',    'Single-qubit average');
        $this->addEntry($em, $cp8, $pv4_tech_m3,  '95',      'Average across 9 qubits');
        $this->addEntry($em, $cp8, $pv4_impact_m1,'0',       'Dataset not yet published');
        $this->addEntry($em, $cp8, $pv4_impact_m2,'1',       'IBM Research collaboration initiated');

        $cp9 = $this->addCheckpoint($em, $project4, 'Below-Threshold Demonstration', '2025-02-28',
            "Milestone achieved: logical error rate 7.2×10⁻⁴ at 50 cycles — below the 10⁻³ threshold. " .
            "Dominant error channel identified as ZZ crosstalk; mitigated via dynamic decoupling pulses. " .
            "Pre-print posted, community response very positive."
        );
        $this->addEntry($em, $cp9, $pv4_sci_m1,   '1',       'Pre-print on arXiv, under review at Nature Physics');
        $this->addEntry($em, $cp9, $pv4_sci_m2,   '3',       'Early citations from IBM and Google groups');
        $this->addEntry($em, $cp9, $pv4_tech_m1,  '0.00072', 'Below threshold — key milestone');
        $this->addEntry($em, $cp9, $pv4_tech_m2,  '99.4',    'Improved after pulse calibration');
        $this->addEntry($em, $cp9, $pv4_tech_m3,  '142',     'T2 improved via flux-noise reduction');
        $this->addEntry($em, $cp9, $pv4_impact_m1,'1840',    'Dataset released, strong uptake');
        $this->addEntry($em, $cp9, $pv4_impact_m2,'3',       'IBM, Google DeepMind, Quantinuum');

        $cp10 = $this->addCheckpoint($em, $project4, 'Project Close-out', '2025-10-15',
            "Nature Physics paper accepted. Final logical error rate 4.1×10⁻⁴ at 100 cycles. " .
            "Open-source decoder library released with 3 800 GitHub stars. " .
            "Project delivered on time and 6% under budget."
        );
        $this->addEntry($em, $cp10, $pv4_sci_m1,   '2',       'Nature Physics + PRL letters');
        $this->addEntry($em, $cp10, $pv4_sci_m2,   '7',       'Nature Physics paper driving citations');
        $this->addEntry($em, $cp10, $pv4_tech_m1,  '0.00041', 'Best result — 100 correction cycles');
        $this->addEntry($em, $cp10, $pv4_tech_m2,  '99.6',    null);
        $this->addEntry($em, $cp10, $pv4_tech_m3,  '168',     null);
        $this->addEntry($em, $cp10, $pv4_impact_m1,'9200',    null);
        $this->addEntry($em, $cp10, $pv4_impact_m2,'5',       'Added IQM and Pasqal');

        // per-metric AI analysis for project 4
        $pv4_tech_m1->setMetricAnalysis([
            'trend'    => 'Logical error rate decreased from 8.2×10⁻³ to 4.1×10⁻⁴ across three checkpoints — a 20x improvement and a clear monotonic decline. The critical below-threshold milestone (10⁻³) was achieved in checkpoint 2 and further improved in checkpoint 3.',
            'forecast' => 'The project has closed. The final rate of 4.1×10⁻⁴ at 100 cycles represents the achieved outcome. Further improvement would require increased code distance (d=5 surface code) beyond the current 9-qubit hardware.',
            'action'   => 'Publish the full error budget analysis as a supplementary dataset to enable the decoder benchmarking community to reproduce and extend these results on larger processors.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-16 11:00:00'));

        $pv4_tech_m2->setMetricAnalysis([
            'trend'    => 'Physical gate fidelity improved steadily from 99.1% to 99.6%, a 0.5pp gain driven by iterative pulse calibration and flux-noise mitigation. While modest in absolute terms, this improvement was critical in enabling the sub-threshold logical error rate.',
            'forecast' => 'The project is complete. The 99.6% average represents near state-of-the-art for superconducting transmon qubits and serves as a strong baseline for any follow-on processor scaling work.',
            'action'   => 'Document the pulse calibration protocol and flux-noise mitigation approach in a methods section or supplementary note, as these techniques have direct transferability to next-generation processor designs.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-16 11:01:00'));

        $pv4_tech_m3->setMetricAnalysis([
            'trend'    => 'T2 coherence time improved from 95 μs to 168 μs — a 77% increase achieved through progressive flux-noise reduction and improved shielding. This improvement was the main enabler of the logical error rate gains in later checkpoints.',
            'forecast' => 'Project complete. The 168 μs T2 is excellent for a multi-qubit processor and demonstrates that the noise environment is well controlled. This result strengthens the case for scaling to a d=5 surface code in a successor project.',
            'action'   => 'Include T2 vs. cycle-count characterisation data in the dataset release to give the community a complete noise model for calibrating decoders on similar hardware.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-16 11:02:00'));

        $pv4_sci_m1->setMetricAnalysis([
            'trend'    => 'Publications grew from 0 to 2, with the pivotal Nature Physics paper accepted at project close. The trajectory was slow early (fabrication-heavy phase) but accelerated once the below-threshold milestone was reached and generated community interest.',
            'forecast' => 'Project complete with 2 publications delivered against the target of 1 high-impact venue. The Nature Physics paper will continue generating citations for 3–5 years given the significance of the below-threshold demonstration.',
            'action'   => 'Monitor citation trajectory quarterly and respond to community questions or reproduction requests to maximise long-term impact. Consider a follow-up letter on the distance-5 scaling roadmap.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-16 11:03:00'));

        $pv4_impact_m1->setMetricAnalysis([
            'trend'    => 'Dataset downloads grew from 0 to 9 200 across two post-release checkpoints — exceptional uptake that reflects strong demand for real hardware error correction data in the quantum computing community.',
            'forecast' => 'Project complete. Download momentum is self-sustaining given the dataset\'s unique value; 15 000+ cumulative downloads within 12 months of release is a reasonable expectation based on current trajectory.',
            'action'   => 'Add a citation request and a version tag to the dataset repository so that community uses can be tracked, and consider registering the dataset with a DOI for formal citability.',
        ])->setMetricAnalyzedAt(new \DateTimeImmutable('2025-10-16 11:04:00'));

        $project4->setTrendsAnalysis([
            'key_trends'         => 'The project achieved all primary objectives. Logical error rate improved 20x from 8.2×10⁻³ to 4.1×10⁻⁴, decisively crossing the below-threshold milestone. T2 coherence time grew 77%, gate fidelity reached 99.6%, and dataset adoption exceeded expectations with 9 200 downloads. Publication in Nature Physics confirms top-tier scientific impact.',
            'concerns'           => 'No unresolved concerns — the project is complete. Retrospectively, the main risk that materialised was ZZ crosstalk identified in checkpoint 2, which was successfully mitigated via dynamic decoupling. Future projects should account for this characterisation time in initial planning.',
            'recommendations'    => 'Leverage the strong community traction (dataset downloads, industry partnerships with 5 leading organisations) to secure funding for a distance-5 surface code successor project. The decoder library (3 800 stars) is a strong foundation for a community-driven follow-on.',
            'overall_assessment' => 'Exemplary project execution. Delivered on time, 6% under budget, with a Nature Physics publication and a dataset that has become a community benchmark. The below-threshold demonstration represents a genuine scientific milestone in fault-tolerant quantum computing. This project sets a high bar for future experimental quantum error correction work.',
        ])->setTrendsAnalyzedAt(new \DateTimeImmutable('2025-10-16 11:05:00'));

        $em->flush();
    }

    private function addValue(ObjectManager $em, Project $project, string $name, ?string $description): ProjectValue
    {
        $v = new ProjectValue();
        $v->setProject($project);
        $v->setName($name);
        $v->setDescription($description);
        $em->persist($v);
        return $v;
    }

    private function addMetric(ObjectManager $em, ProjectValue $value, string $name, string $unit): Metric
    {
        $m = new Metric();
        $m->setProjectValue($value);
        $m->setName($name);
        $m->setUnit($unit);
        $em->persist($m);
        return $m;
    }

    private function addCheckpoint(ObjectManager $em, Project $project, string $title, string $date, string $notes): Checkpoint
    {
        $cp = new Checkpoint();
        $cp->setProject($project);
        $cp->setTitle($title);
        $cp->setDate(new \DateTimeImmutable($date));
        $cp->setNotes($notes);
        $cp->setStatus('done');
        $em->persist($cp);
        return $cp;
    }

    private function addEntry(ObjectManager $em, Checkpoint $cp, Metric $metric, ?string $value, ?string $comment): void
    {
        $e = new MetricEntry();
        $e->setCheckpoint($cp);
        $e->setMetric($metric);
        $e->setValue($value);
        $e->setComment($comment);
        $em->persist($e);
    }
}
