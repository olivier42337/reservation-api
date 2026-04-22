<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Room;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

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
        $qb = $this->createQueryBuilder('r')
            ->where('r.room = :room')
            ->andWhere('r.status != :cancelled')
            ->andWhere('r.startAt < :endAt')
            ->andWhere('r.endAt > :startAt')
            ->setParameter('room', $room)
            ->setParameter('cancelled', 'cancelled')
            ->setParameter('startAt', $startAt)
            ->setParameter('endAt', $endAt);

        if ($excludeReservationId !== null) {
            $qb->andWhere('r.id != :excludeId')
               ->setParameter('excludeId', $excludeReservationId);
        }

        return count($qb->getQuery()->getResult()) > 0;
    }

    /**
     * Retourne toutes les réservations d'un utilisateur.
     */
    public function findByUser(int $userId): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('r.startAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}