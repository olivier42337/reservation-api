<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $startAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $endAt = null;

    #[ORM\Column(length: 20)]
    private ?string $status = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    private ?Room $room = null;

    /**
     * @var Collection<int, ReservationEquipment>
     */
    #[ORM\OneToMany(targetEntity: ReservationEquipment::class, mappedBy: 'reservation', orphanRemoval: true)]
    private Collection $reservationEquipment;

    public function __construct()
    {
        $this->reservationEquipment = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStartAt(): ?\DateTimeImmutable
    {
        return $this->startAt;
    }

    public function setStartAt(\DateTimeImmutable $startAt): static
    {
        $this->startAt = $startAt;

        return $this;
    }

    public function getEndAt(): ?\DateTimeImmutable
    {
        return $this->endAt;
    }

    public function setEndAt(\DateTimeImmutable $endAt): static
    {
        $this->endAt = $endAt;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getRoom(): ?Room
    {
        return $this->room;
    }

    public function setRoom(?Room $room): static
    {
        $this->room = $room;

        return $this;
    }

    /**
     * @return Collection<int, ReservationEquipment>
     */
    public function getReservationEquipment(): Collection
    {
        return $this->reservationEquipment;
    }

    public function addReservationEquipment(ReservationEquipment $reservationEquipment): static
    {
        if (!$this->reservationEquipment->contains($reservationEquipment)) {
            $this->reservationEquipment->add($reservationEquipment);
            $reservationEquipment->setReservation($this);
        }

        return $this;
    }

    public function removeReservationEquipment(ReservationEquipment $reservationEquipment): static
    {
        if ($this->reservationEquipment->removeElement($reservationEquipment)) {
            // set the owning side to null (unless already changed)
            if ($reservationEquipment->getReservation() === $this) {
                $reservationEquipment->setReservation(null);
            }
        }

        return $this;
    }
}
