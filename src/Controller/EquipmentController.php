<?php

namespace App\Controller;

use App\Entity\Equipment;
use App\Repository\EquipmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
final class EquipmentController extends AbstractController
{
    // GET /api/equipment — Lister tout le matériel disponible
    #[Route('/equipment', name: 'equipment_index', methods: ['GET'])]
    public function index(EquipmentRepository $equipmentRepository): JsonResponse
    {
        $equipments = $equipmentRepository->findBy(['isAvailable' => true]);

        $data = array_map(fn(Equipment $equipment) => [
            'id'          => $equipment->getId(),
            'name'        => $equipment->getName(),
            'reference'   => $equipment->getReference(),
            'description' => $equipment->getDescription(),
            'quantity'    => $equipment->getQuantity(),
        ], $equipments);

        return $this->json($data);
    }

    // GET /api/equipment/{id} — Voir un matériel
    #[Route('/equipment/{id}', name: 'equipment_show', methods: ['GET'])]
    public function show(Equipment $equipment): JsonResponse
    {
        if (!$equipment->isAvailable()) {
            return $this->json(
                ['error' => 'Matériel introuvable.'],
                JsonResponse::HTTP_NOT_FOUND
            );
        }

        return $this->json([
            'id'          => $equipment->getId(),
            'name'        => $equipment->getName(),
            'reference'   => $equipment->getReference(),
            'description' => $equipment->getDescription(),
            'quantity'    => $equipment->getQuantity(),
        ]);
    }

    // POST /api/admin/equipment — Créer un matériel (admin)
    #[Route('/admin/equipment', name: 'equipment_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (empty($data['name']) || empty($data['reference']) || empty($data['quantity'])) {
            return $this->json(
                ['error' => 'Les champs name, reference et quantity sont obligatoires.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        $equipment = new Equipment();
        $equipment->setName($data['name']);
        $equipment->setReference($data['reference']);
        $equipment->setDescription($data['description'] ?? null);
        $equipment->setQuantity((int) $data['quantity']);
        $equipment->setIsAvailable(true);

        $em->persist($equipment);
        $em->flush();

        return $this->json([
            'message' => 'Matériel créé avec succès.',
            'equipment' => [
                'id'        => $equipment->getId(),
                'name'      => $equipment->getName(),
                'reference' => $equipment->getReference(),
                'quantity'  => $equipment->getQuantity(),
            ]
        ], JsonResponse::HTTP_CREATED);
    }

    // PUT /api/admin/equipment/{id} — Modifier un matériel (admin)
    #[Route('/admin/equipment/{id}', name: 'equipment_update', methods: ['PUT'])]
    public function update(
        Equipment $equipment,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (isset($data['name']))        $equipment->setName($data['name']);
        if (isset($data['reference']))   $equipment->setReference($data['reference']);
        if (isset($data['description'])) $equipment->setDescription($data['description']);
        if (isset($data['quantity']))    $equipment->setQuantity((int) $data['quantity']);
        if (isset($data['isAvailable'])) $equipment->setIsAvailable((bool) $data['isAvailable']);

        $em->flush();

        return $this->json([
            'message' => 'Matériel mis à jour avec succès.',
            'equipment' => [
                'id'          => $equipment->getId(),
                'name'        => $equipment->getName(),
                'reference'   => $equipment->getReference(),
                'quantity'    => $equipment->getQuantity(),
                'isAvailable' => $equipment->isAvailable(),
            ]
        ]);
    }

    // DELETE /api/admin/equipment/{id} — Désactiver un matériel (admin)
    #[Route('/admin/equipment/{id}', name: 'equipment_delete', methods: ['DELETE'])]
    public function delete(
        Equipment $equipment,
        EntityManagerInterface $em
    ): JsonResponse {
        $equipment->setIsAvailable(false);
        $em->flush();

        return $this->json(
            ['message' => 'Matériel désactivé avec succès.'],
            JsonResponse::HTTP_OK
        );
    }
}