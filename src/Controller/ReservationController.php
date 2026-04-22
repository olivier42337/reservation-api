<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\ReservationEquipment;
use App\Repository\EquipmentRepository;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'api_')]
final class ReservationController extends AbstractController
{
    // GET /api/reservations — Mes réservations (user) ou toutes (admin)
    #[Route('/reservations', name: 'reservations_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): JsonResponse
    {
        $user = $this->getUser();

        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            $reservations = $reservationRepository->findAll();
        } else {
            $reservations = $reservationRepository->findByUser($user->getId());
        }

        $data = array_map(fn(Reservation $r) => $this->formatReservation($r), $reservations);

        return $this->json($data);
    }

    // GET /api/reservations/{id} — Voir une réservation
    #[Route('/reservations/{id}', name: 'reservations_show', methods: ['GET'])]
    public function show(Reservation $reservation): JsonResponse
    {
        $user = $this->getUser();

        // Un user ne peut voir que ses propres réservations
        if (!in_array('ROLE_ADMIN', $user->getRoles()) && $reservation->getUser() !== $user) {
            return $this->json(
                ['error' => 'Accès refusé.'],
                JsonResponse::HTTP_FORBIDDEN
            );
        }

        return $this->json($this->formatReservation($reservation));
    }

    // POST /api/reservations — Créer une réservation
    #[Route('/reservations', name: 'reservations_create', methods: ['POST'])]
    public function create(
        Request $request,
        RoomRepository $roomRepository,
        EquipmentRepository $equipmentRepository,
        EntityManagerInterface $em,
        ReservationService $reservationService
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        // 1. Vérifier les champs obligatoires
        if (empty($data['startAt']) || empty($data['endAt'])) {
            return $this->json(
                ['error' => 'Les champs startAt et endAt sont obligatoires.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        // 2. Convertir les dates
        try {
            $startAt = new \DateTimeImmutable($data['startAt']);
            $endAt   = new \DateTimeImmutable($data['endAt']);
        } catch (\Exception $e) {
            return $this->json(
                ['error' => 'Format de date invalide. Utilisez le format ISO 8601 : 2026-04-20T09:00:00'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        // 3. Vérifier que la fin est après le début
        if (!$reservationService->isValidDateRange($startAt, $endAt)) {
            return $this->json(
                ['error' => 'La date de fin doit être après la date de début.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        // 4. Créer la réservation
        $reservation = new Reservation();
        $reservation->setUser($this->getUser());
        $reservation->setStartAt($startAt);
        $reservation->setEndAt($endAt);
        $reservation->setStatus('pending');
        $reservation->setCreatedAt(new \DateTimeImmutable());

        // 5. Associer une salle si fournie
        if (!empty($data['roomId'])) {
            $room = $roomRepository->find($data['roomId']);

            if (!$room || !$room->isActive()) {
                return $this->json(
                    ['error' => 'Salle introuvable ou inactive.'],
                    JsonResponse::HTTP_NOT_FOUND
                );
            }

            // 6. Vérifier les conflits de réservation
            if ($reservationService->hasRoomConflict($room, $startAt, $endAt)) {
                return $this->json(
                    ['error' => 'Cette salle est déjà réservée sur ce créneau.'],
                    JsonResponse::HTTP_CONFLICT
                );
            }

            $reservation->setRoom($room);
        }

        $em->persist($reservation);

        // 7. Associer du matériel si fourni
        if (!empty($data['equipments']) && is_array($data['equipments'])) {
            foreach ($data['equipments'] as $equipmentData) {
                if (empty($equipmentData['id']) || empty($equipmentData['quantity'])) {
                    continue;
                }

                $equipment = $equipmentRepository->find($equipmentData['id']);
                if (!$equipment || !$equipment->isAvailable()) {
                    continue;
                }

                $reservationEquipment = new ReservationEquipment();
                $reservationEquipment->setReservation($reservation);
                $reservationEquipment->setEquipment($equipment);
                $reservationEquipment->setQuantity((int) $equipmentData['quantity']);

                $em->persist($reservationEquipment);
            }
        }

        $em->flush();
        $em->refresh($reservation);

        return $this->json(
            $this->formatReservation($reservation),
            JsonResponse::HTTP_CREATED
        );
    }

    // PATCH /api/reservations/{id}/cancel — Annuler une réservation
    #[Route('/reservations/{id}/cancel', name: 'reservations_cancel', methods: ['PATCH'])]
    public function cancel(
        Reservation $reservation,
        EntityManagerInterface $em
    ): JsonResponse {
        $user = $this->getUser();

        // Un user ne peut annuler que ses propres réservations
        if (!in_array('ROLE_ADMIN', $user->getRoles()) && $reservation->getUser() !== $user) {
            return $this->json(
                ['error' => 'Accès refusé.'],
                JsonResponse::HTTP_FORBIDDEN
            );
        }

        if ($reservation->getStatus() === 'cancelled') {
            return $this->json(
                ['error' => 'Cette réservation est déjà annulée.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        $reservation->setStatus('cancelled');
        $em->flush();

        return $this->json([
            'message' => 'Réservation annulée avec succès.',
            'reservation' => $this->formatReservation($reservation)
        ]);
    }

    // PATCH /api/admin/reservations/{id}/confirm — Confirmer (admin)
    #[Route('/admin/reservations/{id}/confirm', name: 'reservations_confirm', methods: ['PATCH'])]
    public function confirm(
        Reservation $reservation,
        EntityManagerInterface $em
    ): JsonResponse {
        if ($reservation->getStatus() !== 'pending') {
            return $this->json(
                ['error' => 'Seules les réservations en attente peuvent être confirmées.'],
                JsonResponse::HTTP_BAD_REQUEST
            );
        }

        $reservation->setStatus('confirmed');
        $em->flush();

        return $this->json([
            'message' => 'Réservation confirmée avec succès.',
            'reservation' => $this->formatReservation($reservation)
        ]);
    }

    // Méthode privée pour formater une réservation en tableau
    private function formatReservation(Reservation $r): array
    {
        $equipments = [];
        foreach ($r->getReservationEquipment() as $re) {
            $equipments[] = [
                'id'       => $re->getEquipment()->getId(),
                'name'     => $re->getEquipment()->getName(),
                'quantity' => $re->getQuantity(),
            ];
        }

        return [
            'id'        => $r->getId(),
            'status'    => $r->getStatus(),
            'startAt'   => $r->getStartAt()->format('Y-m-d H:i:s'),
            'endAt'     => $r->getEndAt()->format('Y-m-d H:i:s'),
            'createdAt' => $r->getCreatedAt()->format('Y-m-d H:i:s'),
            'user'      => [
                'id'    => $r->getUser()->getId(),
                'email' => $r->getUser()->getEmail(),
            ],
            'room'       => $r->getRoom() ? [
                'id'   => $r->getRoom()->getId(),
                'name' => $r->getRoom()->getName(),
            ] : null,
            'equipments' => $equipments,
        ];
    }
}