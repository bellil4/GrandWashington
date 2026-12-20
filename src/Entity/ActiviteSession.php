<?php

namespace App\Entity;

use App\Repository\ActiviteSessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ActiviteSessionRepository::class)]
#[ORM\Table(name: 'activite_session')]
#[ORM\UniqueConstraint(name: 'uniq_activite_session_start', columns: ['activity_id', 'starts_at'])]
#[ORM\Index(name: 'idx_activite_session_start', columns: ['starts_at', 'is_available'])]
class ActiviteSession
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'sessions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Activite $activity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotBlank]
    #[Assert\GreaterThan('now', message: 'La séance doit être programmée dans le futur.')]
    private ?\DateTimeImmutable $startsAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotBlank]
    #[Assert\GreaterThan(propertyPath: 'startsAt', message: 'La fin doit être après le début.')]
    private ?\DateTimeImmutable $endsAt = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\Range(min: 1, max: 500)]
    private int $capacity = 10;

    #[ORM\Column]
    private int $reservedParticipants = 0;

    #[ORM\Column]
    private bool $isAvailable = true;

    /** @var Collection<int, ActiviteReservation> */
    #[ORM\OneToMany(targetEntity: ActiviteReservation::class, mappedBy: 'session')]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getActivity(): ?Activite { return $this->activity; }
    public function setActivity(?Activite $activity): static { $this->activity = $activity; return $this; }
    public function getStartsAt(): ?\DateTimeImmutable { return $this->startsAt; }
    public function setStartsAt(?\DateTimeImmutable $startsAt): static { $this->startsAt = $startsAt; return $this; }
    public function getEndsAt(): ?\DateTimeImmutable { return $this->endsAt; }
    public function setEndsAt(?\DateTimeImmutable $endsAt): static { $this->endsAt = $endsAt; return $this; }
    public function getCapacity(): int { return $this->capacity; }
    public function setCapacity(int $capacity): static { $this->capacity = $capacity; return $this; }
    public function getReservedParticipants(): int { return $this->reservedParticipants; }
    public function getRemainingCapacity(): int { return max(0, $this->capacity - $this->reservedParticipants); }
    public function isAvailable(): bool { return $this->isAvailable; }
    public function setIsAvailable(bool $isAvailable): static { $this->isAvailable = $isAvailable; return $this; }

    /** @return Collection<int, ActiviteReservation> */
    public function getReservations(): Collection { return $this->reservations; }

    public function __toString(): string
    {
        return $this->startsAt?->format('d/m/Y à H:i') ?? 'Séance';
    }
}
