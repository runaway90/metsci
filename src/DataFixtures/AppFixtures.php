<?php

namespace App\DataFixtures;

use App\Entity\Checkpoint;
use App\Entity\Metric;
use App\Entity\MetricCatalog;
use App\Entity\MetricEntry;
use App\Entity\Project;
use App\Entity\ProjectValue;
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
