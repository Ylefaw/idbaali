<?php

namespace App\Entity;

use App\Repository\ConversationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConversationRepository::class)]
class Conversation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $participant1 = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $participant2 = null;

    #[ORM\ManyToOne(targetEntity: Offre::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Offre $offre = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $updatedAt = null;

    /** @var Collection<int, MessageInterne> */
    #[ORM\OneToMany(targetEntity: MessageInterne::class, mappedBy: 'conversation', cascade: ['remove'])]
    #[ORM\OrderBy(['envoyeLe' => 'ASC'])]
    private Collection $messages;

    public function __construct()
    {
        $this->updatedAt = new \DateTime();
        $this->messages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getParticipant1(): ?User
    {
        return $this->participant1;
    }

    public function setParticipant1(User $participant1): static
    {
        $this->participant1 = $participant1;

        return $this;
    }

    public function getParticipant2(): ?User
    {
        return $this->participant2;
    }

    public function setParticipant2(User $participant2): static
    {
        $this->participant2 = $participant2;

        return $this;
    }

    public function getOffre(): ?Offre
    {
        return $this->offre;
    }

    public function setOffre(?Offre $offre): static
    {
        $this->offre = $offre;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /** @return Collection<int, MessageInterne> */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function involvesUser(User $user): bool
    {
        return $this->participant1?->getId() === $user->getId()
            || $this->participant2?->getId() === $user->getId();
    }

    public function getOtherParticipant(User $user): ?User
    {
        if ($this->participant1?->getId() === $user->getId()) {
            return $this->participant2;
        }

        if ($this->participant2?->getId() === $user->getId()) {
            return $this->participant1;
        }

        return null;
    }
}
