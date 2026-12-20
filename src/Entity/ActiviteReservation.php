<?php

namespace App\Entity;

use App\Repository\ActiviteReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ActiviteReservationRepository::class)]
#[ORM\Table(name: 'activite_reservation')]
#[ORM\Index(name: 'idx_activite_reservation_status', columns: ['status', 'created_at'])]
class ActiviteReservation
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_PENDING => 'En attente',
        self::STATUS_CONFIRMED => 'Confirmée',
        self::STATUS_COMPLETED => 'Terminée',
        self::STATUS_CANCELLED => 'Annulée',
    ];

    public const BLOCKING_STATUSES = [self::STATUS_PENDING, self::STATUS_CONFIRMED];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private ?string $reference = null;

    #[ORM\ManyToOne(inversedBy: 'activityReservations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?ActiviteSession $session = null;

    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\Range(min: 1, max: 500)]
    private int $participants = 1;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $unitPrice = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalPrice = '0.00';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_PENDING, self::STATUS_CONFIRMED, self::STATUS_CANCELLED, self::STATUS_COMPLETED])]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->reference = 'ACT-'.strtoupper(bin2hex(random_bytes(4)));
    }

    public function getId(): ?int { return $this->id; }
    public function getReference(): ?string { return $this->reference; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): static { $this->user = $user; return $this; }
    public function getSession(): ?ActiviteSession { return $this->session; }
    public function setSession(?ActiviteSession $session): static { $this->session = $session; return $this; }
    public function getActivity(): ?Activite { return $this->session?->getActivity(); }
    public function getParticipants(): int { return $this->participants; }
    public function setParticipants(int $participants): static { $this->participants = $participants; return $this; }
    public function getUnitPrice(): float { return (float) $this->unitPrice; }
    public function setUnitPrice(float|string $unitPrice): static { $this->unitPrice = (string) $unitPrice; return $this; }
    public function getTotalPrice(): float { return (float) $this->totalPrice; }
    public function setTotalPrice(float|string $totalPrice): static { $this->totalPrice = (string) $totalPrice; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_CONFIRMED => 'success',
            self::STATUS_COMPLETED => 'info',
            default => 'danger',
        };
    }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    public function isCancellable(): bool
    {
        return in_array($this->status, self::BLOCKING_STATUSES, true)
            && $this->session?->getStartsAt() > new \DateTimeImmutable();
    }
}
