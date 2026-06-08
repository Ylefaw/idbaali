<?php

namespace App\Entity;

use App\Repository\CreneauRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CreneauRepository::class)]
class Creneau
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $horaire = null;

    #[ORM\Column(type: 'integer')]
    private ?int $duree = 60;

    #[ORM\Column]
    private bool $disponible = true;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $proprietaire = null;

    #[ORM\OneToOne(targetEntity: Rendezvous::class, mappedBy: 'creneau')]
    private ?Rendezvous $rendezvous = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHoraire(): ?\DateTimeInterface
    {
        return $this->horaire;
    }

    public function setHoraire(\DateTimeInterface $horaire): static
    {
        $this->horaire = $horaire;

        return $this;
    }

    public function getDuree(): ?int
    {
        return $this->duree;
    }

    public function setDuree(int $duree): static
    {
        $this->duree = $duree;

        return $this;
    }

    public function isDisponible(): bool
    {
        return $this->disponible;
    }

    public function setDisponible(bool $disponible): static
    {
        $this->disponible = $disponible;

        return $this;
    }

    public function getProprietaire(): ?User
    {
        return $this->proprietaire;
    }

    public function setProprietaire(User $proprietaire): static
    {
        $this->proprietaire = $proprietaire;

        return $this;
    }

    public function getRendezvous(): ?Rendezvous
    {
        return $this->rendezvous;
    }

    public function setRendezvous(?Rendezvous $rendezvous): static
    {
        if ($rendezvous === null && $this->rendezvous !== null) {
            $this->rendezvous->setCreneau(null);
        }

        if ($rendezvous !== null && $rendezvous->getCreneau() !== $this) {
            $rendezvous->setCreneau($this);
        }

        $this->rendezvous = $rendezvous;

        return $this;
    }
}
