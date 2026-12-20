<?php

namespace App\Entity;

use App\Repository\ActiviteCategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ActiviteCategorieRepository::class)]
#[ORM\Table(name: 'activite_categorie')]
#[UniqueEntity(fields: ['name'], message: 'Cette catégorie d’activité existe déjà.')]
class ActiviteCategorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 80)]
    private ?string $name = null;

    #[ORM\Column(length: 100, unique: true)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 1000)]
    private ?string $description = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^bi-[a-z0-9\-]+$/', message: 'Icône Bootstrap invalide.')]
    private string $icon = 'bi-stars';

    #[ORM\Column]
    private bool $isActive = true;

    /** @var Collection<int, Activite> */
    #[ORM\OneToMany(targetEntity: Activite::class, mappedBy: 'category')]
    private Collection $activities;

    public function __construct()
    {
        $this->activities = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): static { $this->name = $name; return $this; }
    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $slug): static { $this->slug = $slug; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }
    public function getIcon(): string { return $this->icon; }
    public function setIcon(?string $icon): static { $this->icon = (string) $icon; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): static { $this->isActive = $isActive; return $this; }

    /** @return Collection<int, Activite> */
    public function getActivities(): Collection { return $this->activities; }

    public function __toString(): string { return (string) $this->name; }
}
