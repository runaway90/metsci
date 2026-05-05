<?php

namespace App\Controller;

use App\Entity\Metric;
use App\Entity\ProjectValue;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/projects/{projectId}/values/{valueId}/metrics', name: 'metric_')]
class MetricController extends AbstractController
{
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(int $valueId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $value = $em->find(ProjectValue::class, $valueId);
        $this->denyAccessUnlessGranted('edit', $value->getProject());

        $data = json_decode($request->getContent(), true);

        $metric = new Metric();
        $metric->setProjectValue($value);
        $metric->setName($data['name']);
        $metric->setUnit($data['unit'] ?? null);

        $em->persist($metric);
        $em->flush();

        return $this->json([
            'id' => $metric->getId(),
            'name' => $metric->getName(),
            'unit' => $metric->getUnit(),
        ]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $valueId, Metric $metric, EntityManagerInterface $em): JsonResponse
    {
        $this->denyAccessUnlessGranted('edit', $metric->getProjectValue()->getProject());
        $em->remove($metric);
        $em->flush();
        return $this->json(['ok' => true]);
    }
}
