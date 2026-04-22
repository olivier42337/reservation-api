<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Room;
use App\Repository\ReservationRepository;

class ReservationService
{
    public function __construct(
        private ReservationRepository $reservationRepository
    ) {}

    /**
     * Vérifie si une salle est déjà réservée sur un créneau donné.
     * Retourne true s'il y a un conflit, false sinon.
     */
    public function hasRoomConflict(
        Room $room,
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt,
        ?int $excludeReservationId = null
    ): bool {
        return $this->reservationRepository->hasRoomConflict(
            $room,
            $startAt,
            $endAt,
            $excludeReservationId
        );
    }

    /**
     * Vérifie que la date de fin est après la date de début.
     */
    public function isValidDateRange(
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt
    ): bool {
        return $endAt > $startAt;
    }
}