<?php

namespace App\Controller;

use App\Entity\MetricCatalog;
use App\Entity\ValueCatalog;
use App\Repository\MetricCatalogRepository;
use App\Repository\ValueCatalogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/catalog', name: 'catalog_')]
class CatalogController extends AbstractController
{
    #[Route('/data', name: 'data', methods: ['GET'])]
    public function data(ValueCatalogRepository $valueRepo, MetricCatalogRepository $metricRepo): JsonResponse
    {
        return $this->json([
            'values' => array_map(fn($v) => [
                'id'          => $v->getId(),
                'name'        => $v->getName(),
                'description' => $v->getDescription(),
            ], $valueRepo->findBy([], ['name' => 'ASC'])),
            'metrics' => array_map(fn($m) => [
                'id'           => $m->getId(),
                'name'         => $m->getName(),
                'unit'         => $m->getUnit(),
                'description'  => $m->getDescription(),
                'suggestedFor' => $m->getSuggestedFor()?->getName(),
            ], $metricRepo->findBy([], ['name' => 'ASC'])),
        ]);
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        ValueCatalogRepository $valueRepo,
        MetricCatalogRepository $metricRepo,
        \App\Repository\UnitRepository $unitRepo,
    ): Response {
        $values = $valueRepo->findBy([], ['name' => 'ASC']);

        $valuesData = [];
        foreach ($values as $v) {
            $valuesData[$v->getId()] = [
                'id'          => $v->getId(),
                'name'        => $v->getName(),
                'description' => $v->getDescription(),
                'isSystem'    => $v->isSystem(),
                'metrics'     => [],
            ];
        }

        foreach ($metricRepo->findBy([], ['name' => 'ASC']) as $m) {
            $sf = $m->getSuggestedFor();
            if ($sf && isset($valuesData[$sf->getId()])) {
                $valuesData[$sf->getId()]['metrics'][] = [
                    'id'          => $m->getId(),
                    'name'        => $m->getName(),
                    'unit'        => $m->getUnit(),
                    'description' => $m->getDescription(),
                    'isSystem'    => $m->isSystem(),
                ];
            }
        }

        $units = array_map(fn($u) => [
            'id'          => $u->getId(),
            'name'        => $u->getName(),
            'description' => $u->getDescription(),
            'isSystem'    => $u->isSystem(),
        ], $unitRepo->findBy([], ['name' => 'ASC']));

        return $this->render('catalog/index.html.twig', [
            'values' => array_values($valuesData),
            'units'  => $units,
        ]);
    }

    #[Route('/values', name: 'create_value', methods: ['POST'])]
    public function createValue(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $value = new ValueCatalog();
        $value->setName($data['name']);
        $value->setDescription($data['description'] ?? null);
        $value->setIsSystem(false);

        $em->persist($value);
        $em->flush();

        return $this->json([
            'id'          => $value->getId(),
            'name'        => $value->getName(),
            'description' => $value->getDescription(),
            'isSystem'    => false,
            'metrics'     => [],
        ]);
    }

    #[Route('/values/{id}', name: 'delete_value', methods: ['DELETE'])]
    public function deleteValue(ValueCatalog $value, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($value);
        $em->flush();
        return $this->json(['ok' => true]);
    }

    #[Route('/values/{id}/metrics', name: 'create_metric', methods: ['POST'])]
    public function createMetric(ValueCatalog $value, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $metric = new MetricCatalog();
        $metric->setSuggestedFor($value);
        $metric->setName($data['name']);
        $metric->setUnit($data['unit'] ?? null);
        $metric->setDescription($data['description'] ?? null);
        $metric->setIsSystem(false);

        $em->persist($metric);
        $em->flush();

        return $this->json([
            'id'          => $metric->getId(),
            'name'        => $metric->getName(),
            'unit'        => $metric->getUnit(),
            'description' => $metric->getDescription(),
            'isSystem'    => false,
        ]);
    }

    #[Route('/values/{valueId}/metrics/{id}', name: 'delete_metric', methods: ['DELETE'])]
    public function deleteMetric(MetricCatalog $metric, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($metric);
        $em->flush();
        return $this->json(['ok' => true]);
    }
}
