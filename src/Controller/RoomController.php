<?php

namespace App\Controller;

use App\Entity\Room;
use App\Repository\RoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
final class RoomController extends AbstractController
{
    // GET /api/rooms — Lister toutes les salles actives
    #[Route('/rooms', name: 'rooms_index', methods: ['GET'])]
    public function index(RoomRepository $roomRepository): JsonResponse
    {
        $rooms = $roomRepository->findBy(['isActive' => true]);

        $data = array_map(fn(Room $room) => [
            'id'          => $room->getId(),
            'name'        => $room->getName(),
            'capacity'    => $room->getCapacity(),
            'location'    => $room->getLocation(),
            'description' => $room->getDescription(),
        ], $rooms);

        return $this->json($data);
    }

    // GET /api/rooms/{id} — Voir une salle
    #[Route('/rooms/{id}', name: 'rooms_show', methods: ['GET'])]
    public function show(Room $room): JsonResponse
    {
        if (!$room->isActive()) {
            return $this->json(
                ['error' => 'Salle introuvable.'],
                JsonResponse::HTTP_NOT_FOUND
            );
        }

        return $this->json([
            'id'          => $room->getId(),
            'name'        => $room->getName(),
            'capacity'    => $room->getCapacity(),
            'location'    => $room->getLocation(),
            'description' => $room->getDescription(),
        ]);
    }

    // POST /api/admin/rooms — Créer une salle (admin)
    #[Route('/admin/rooms', name: 'rooms_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (empty($data['name']) || empty($data['capacity']) || empty($data['location'])) {
            return $this->json(
                ['error' => 'Les champs name, capacity et location sont obligatoires.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        $room = new Room();
        $room->setName($data['name']);
        $room->setCapacity((int) $data['capacity']);
        $room->setLocation($data['location']);
        $room->setDescription($data['description'] ?? null);
        $room->setIsActive(true);

        $em->persist($room);
        $em->flush();

        return $this->json([
            'message' => 'Salle créée avec succès.',
            'room' => [
                'id'       => $room->getId(),
                'name'     => $room->getName(),
                'capacity' => $room->getCapacity(),
                'location' => $room->getLocation(),
            ]
        ], JsonResponse::HTTP_CREATED);
    }

    // PUT /api/admin/rooms/{id} — Modifier une salle (admin)
    #[Route('/admin/rooms/{id}', name: 'rooms_update', methods: ['PUT'])]
    public function update(
        Room $room,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (isset($data['name']))        $room->setName($data['name']);
        if (isset($data['capacity']))    $room->setCapacity((int) $data['capacity']);
        if (isset($data['location']))    $room->setLocation($data['location']);
        if (isset($data['description'])) $room->setDescription($data['description']);
        if (isset($data['isActive']))    $room->setIsActive((bool) $data['isActive']);

        $em->flush();

        return $this->json([
            'message' => 'Salle mise à jour avec succès.',
            'room' => [
                'id'       => $room->getId(),
                'name'     => $room->getName(),
                'capacity' => $room->getCapacity(),
                'location' => $room->getLocation(),
                'isActive' => $room->isActive(),
            ]
        ]);
    }

    // DELETE /api/admin/rooms/{id} — Désactiver une salle (admin)
    #[Route('/admin/rooms/{id}', name: 'rooms_delete', methods: ['DELETE'])]
    public function delete(
        Room $room,
        EntityManagerInterface $em
    ): JsonResponse {
        $room->setIsActive(false);
        $em->flush();

        return $this->json(
            ['message' => 'Salle désactivée avec succès.'],
            JsonResponse::HTTP_OK
        );
    }
}