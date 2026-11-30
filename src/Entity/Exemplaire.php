<?php

namespace App\Entity;

use App\Enum\StatutExemplaire;
use App\Repository\ExemplaireRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ExemplaireRepository::class)]
#[UniqueEntity('codeBarres')]
class Exemplaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Edition $edition = null;

    #[ORM\Column(length: 30, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 30)]
    private ?string $codeBarres = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Site $siteRattachement = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Site $siteActuel = null;

    #[ORM\Column(length: 20, enumType: StatutExemplaire::class)]
    #[Assert\NotNull]
    private ?StatutExemplaire $statut = StatutExemplaire::Disponible;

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

    public function getCodeBarres(): ?string
    {
        return $this->codeBarres;
    }

    public function setCodeBarres(?string $codeBarres): static
    {
        $this->codeBarres = $codeBarres;

        return $this;
    }

    public function getSiteRattachement(): ?Site
    {
        return $this->siteRattachement;
    }

    public function setSiteRattachement(?Site $siteRattachement): static
    {
        $this->siteRattachement = $siteRattachement;

        return $this;
    }

    public function getSiteActuel(): ?Site
    {
        return $this->siteActuel;
    }

    public function setSiteActuel(?Site $siteActuel): static
    {
        $this->siteActuel = $siteActuel;

        return $this;
    }

    public function getStatut(): ?StatutExemplaire
    {
        return $this->statut;
    }

    public function setStatut(?StatutExemplaire $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->codeBarres;
    }
}
