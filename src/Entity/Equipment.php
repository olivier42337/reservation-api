<?php

namespace App\Entity;

use App\Repository\EquipmentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EquipmentRepository::class)]
class Equipment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private ?string $name = null;

   #[ORM\Column(length: 100)]
private ?string $reference = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?int $quantity = null;

    #[ORM\Column]
    private ?bool $isAvailable = null;

    /**
     * @var Collection<int, ReservationEquipment>
     */
    #[ORM\OneToMany(targetEntity: ReservationEquipment::class, mappedBy: 'equipment')]
    private Collection $reservationEquipment;

    public function __construct()
    {
        $this->reservationEquipment = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function isAvailable(): ?bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;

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
            $reservationEquipment->setEquipment($this);
        }

        return $this;
    }

    public function removeReservationEquipment(ReservationEquipment $reservationEquipment): static
    {
        if ($this->reservationEquipment->removeElement($reservationEquipment)) {
            // set the owning side to null (unless already changed)
            if ($reservationEquipment->getEquipment() === $this) {
                $reservationEquipment->setEquipment(null);
            }
        }

        return $this;
    }
}
