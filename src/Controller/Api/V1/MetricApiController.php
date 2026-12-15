<?php

namespace App\Controller\Api\V1;

use App\Entity\Checkpoint;
use App\Entity\Metric;
use App\Entity\MetricEntry;
use App\Repository\MetricEntryRepository;
use App\Repository\MetricRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1', name: 'api_v1_metric_')]
#[IsGranted('ROLE_USER')]
class MetricApiController extends AbstractController
{
    #[Route('/projects/{id}/metrics', name: 'list', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function list(
        int $id,
        EntityManagerInterface $em,
    ): JsonResponse {
        $project = $em->find(\App\Entity\Project::class, $id);
        if (!$project) {
            return $this->json(['error' => 'Not found'], 404);
        }
        $this->denyAccessUnlessGranted('view', $project);

        $metrics = [];
        foreach ($project->getValues() as $pv) {
            foreach ($pv->getMetrics() as $m) {
                if (!$m->isActive()) continue;
                $metrics[] = $this->serializeMetric($m, $pv->getName());
            }
        }

        return $this->json($metrics);
    }

    #[Route('/metrics/{id}', name: 'get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(Metric $metric): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $metric->getProjectValue()->getProject());

        return $this->json($this->serializeMetric($metric));
    }

    #[Route('/metrics/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Metric $metric, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $metric->getProjectValue()->getProject());

        $d = json_decode($request->getContent(), true) ?? [];

        if (isset($d['name'])) {
            $metric->setName(mb_strimwidth(trim($d['name']), 0, 254, '…'));
        }
        if (array_key_exists('unit', $d)) {
            $metric->setUnit($d['unit'] ?: null);
        }
        if (array_key_exists('target', $d)) {
            $metric->setTarget($d['target'] !== null ? (float) $d['target'] : null);
        }
        if (isset($d['targetDirection']) && in_array($d['targetDirection'], ['up', 'down', 'none'])) {
            $metric->setTargetDirection($d['targetDirection']);
        }
        if (isset($d['isActive'])) {
            $metric->setIsActive((bool) $d['isActive']);
        }

        $em->flush();
        return $this->json($this->serializeMetric($metric));
    }

    #[Route('/checkpoints/{id}/entries', name: 'entries_list', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function entriesList(Checkpoint $checkpoint): JsonResponse
    {
        $this->denyAccessUnlessGranted('view', $checkpoint->getProject());

        $entries = [];
        foreach ($checkpoint->getMetricEntries() as $e) {
            $entries[] = [
                'metricId'   => $e->getMetric()->getId(),
                'metricName' => $e->getMetric()->getName(),
                'unit'       => $e->getMetric()->getUnit(),
                'value'      => $e->getValue() !== null ? (float) $e->getValue() : null,
                'comment'    => $e->getComment(),
            ];
        }

        return $this->json($entries);
    }

    #[Route('/checkpoints/{id}/entries', name: 'entries_save', methods: ['PUT'], requirements: ['id' => '\d+'])]
    public function entriesSave(
        Checkpoint $checkpoint,
        Request $request,
        EntityManagerInterface $em,
        MetricEntryRepository $entryRepo,
        MetricRepository $metricRepo,
    ): JsonResponse {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        $data = json_decode($request->getContent(), true) ?? [];
        if (!is_array($data)) {
            return $this->json(['error' => 'Body must be a JSON array of {metricId, value, comment}'], 422);
        }

        $existing = [];
        foreach ($checkpoint->getMetricEntries() as $e) {
            $existing[$e->getMetric()->getId()] = $e;
        }

        $saved = 0;
        foreach ($data as $item) {
            $metricId = (int) ($item['metricId'] ?? 0);
            $metric   = $metricRepo->find($metricId);
            if (!$metric || $metric->getProjectValue()->getProject()->getId() !== $checkpoint->getProject()->getId()) {
                continue;
            }

            $entry = $existing[$metricId] ?? null;
            if (!$entry) {
                $entry = new MetricEntry();
                $entry->setMetric($metric);
                $entry->setCheckpoint($checkpoint);
                $em->persist($entry);
            }

            $value = isset($item['value']) && $item['value'] !== '' ? (string)(float) $item['value'] : null;
            $entry->setValue($value);
            $entry->setComment($item['comment'] ?? null);
            $saved++;
        }

        $em->flush();
        return $this->json(['saved' => $saved]);
    }

    #[Route('/checkpoints/{id}/import-csv', name: 'entries_import_csv', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function importCsv(
        Checkpoint $checkpoint,
        Request $request,
        EntityManagerInterface $em,
        MetricEntryRepository $entryRepo,
        MetricRepository $metricRepo,
    ): JsonResponse {
        $this->denyAccessUnlessGranted('edit', $checkpoint->getProject());

        $file = $request->files->get('file');
        if (!$file) {
            $raw = $request->getContent();
            if (!$raw) {
                return $this->json(['error' => 'Provide CSV file as multipart "file" or raw body'], 422);
            }
            $csv = $raw;
        } else {
            $csv = file_get_contents($file->getPathname());
        }

        $lines  = array_filter(explode("\n", str_replace("\r\n", "\n", trim($csv))));
        $header = str_getcsv(array_shift($lines));

        $nameCol  = array_search('metric', array_map('strtolower', array_map('trim', $header)));
        $valueCol = array_search('value', array_map('strtolower', array_map('trim', $header)));

        if ($nameCol === false || $valueCol === false) {
            return $this->json(['error' => 'CSV must have "metric" and "value" columns'], 422);
        }

        $commentCol = array_search('comment', array_map('strtolower', array_map('trim', $header)));

        $allMetrics = [];
        foreach ($checkpoint->getProject()->getValues() as $pv) {
            foreach ($pv->getMetrics() as $m) {
                if ($m->isActive()) {
                    $allMetrics[mb_strtolower($m->getName())] = $m;
                }
            }
        }

        $existing = [];
        foreach ($checkpoint->getMetricEntries() as $e) {
            $existing[$e->getMetric()->getId()] = $e;
        }

        $imported = 0;
        $skipped  = 0;
        foreach ($lines as $line) {
            $cols   = str_getcsv($line);
            $name   = mb_strtolower(trim($cols[$nameCol] ?? ''));
            $value  = trim($cols[$valueCol] ?? '');
            $metric = $allMetrics[$name] ?? null;

            if (!$metric || $value === '') {
                $skipped++;
                continue;
            }

            $entry = $existing[$metric->getId()] ?? null;
            if (!$entry) {
                $entry = new MetricEntry();
                $entry->setMetric($metric);
                $entry->setCheckpoint($checkpoint);
                $em->persist($entry);
            }

            $entry->setValue((string)(float) $value);
            if ($commentCol !== false && isset($cols[$commentCol])) {
                $entry->setComment(trim($cols[$commentCol]) ?: null);
            }
            $imported++;
        }

        $em->flush();
        return $this->json(['imported' => $imported, 'skipped' => $skipped]);
    }

    private function serializeMetric(Metric $m, ?string $valueName = null): array
    {
        $data = [
            'id'              => $m->getId(),
            'name'            => $m->getName(),
            'unit'            => $m->getUnit(),
            'target'          => $m->getTarget(),
            'targetDirection' => $m->getTargetDirection(),
            'isActive'        => $m->isActive(),
        ];
        if ($valueName !== null) {
            $data['valueName'] = $valueName;
        }
        return $data;
    }
}
