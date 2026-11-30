<?php

namespace App\Entity;

use App\Enum\RoleContribution;
use App\Repository\ContributionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContributionRepository::class)]
#[ORM\UniqueConstraint(columns: ['edition_id', 'personne_id', 'role'])]
#[UniqueEntity(['edition', 'personne', 'role'])]
class Contribution
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Personne $personne = null;

    #[ORM\Column(length: 20, enumType: RoleContribution::class)]
    #[Assert\NotNull]
    private ?RoleContribution $role = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): static
    {
        $this->edition = $edition;

        return $this;
    }

    public function getPersonne(): ?Personne
    {
        return $this->personne;
    }

    public function setPersonne(?Personne $personne): static
    {
        $this->personne = $personne;

        return $this;
    }

    public function getRole(): ?RoleContribution
    {
        return $this->role;
    }

    public function setRole(?RoleContribution $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s : %s', $this->role?->libelle(), $this->personne);
    }
}
