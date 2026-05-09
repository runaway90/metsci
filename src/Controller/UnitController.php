<?php

namespace App\Controller;

use App\Entity\Unit;
use App\Repository\UnitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/units', name: 'unit_')]
class UnitController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(UnitRepository $repo): JsonResponse
    {
        return $this->json(array_map(fn(Unit $u) => [
            'id'          => $u->getId(),
            'name'        => $u->getName(),
            'description' => $u->getDescription(),
            'isSystem'    => $u->isSystem(),
        ], $repo->findBy([], ['name' => 'ASC'])));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, EntityManagerInterface $em, UnitRepository $repo): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $name = trim($data['name'] ?? '');

        if ($name === '') {
            return $this->json(['error' => 'Name is required'], 400);
        }

        if ($repo->findOneBy(['name' => $name])) {
            return $this->json(['error' => 'Unit already exists'], 409);
        }

        $unit = new Unit();
        $unit->setName($name);
        $unit->setDescription($data['description'] ?? null);
        $unit->setIsSystem(false);

        $em->persist($unit);
        $em->flush();

        return $this->json([
            'id'          => $unit->getId(),
            'name'        => $unit->getName(),
            'description' => $unit->getDescription(),
            'isSystem'    => false,
        ]);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(Unit $unit, EntityManagerInterface $em): JsonResponse
    {
        if ($unit->isSystem()) {
            return $this->json(['error' => 'Cannot delete system unit'], 403);
        }

        $em->remove($unit);
        $em->flush();
        return $this->json(['ok' => true]);
    }
}
