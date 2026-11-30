<?php

namespace App\Entity;

use App\Enum\Support;
use App\Repository\EditionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EditionRepository::class)]
#[UniqueEntity('isbn')]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Oeuvre $oeuvre = null;

    #[ORM\Column(length: 13, unique: true, nullable: true)]
    #[Assert\Length(max: 13)]
    private ?string $isbn = null;

    #[ORM\Column(length: 20, enumType: Support::class)]
    #[Assert\NotNull]
    private ?Support $support = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\Length(max: 150)]
    private ?string $editeur = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $anneePublication = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $langue = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $couvertureUrl = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOeuvre(): ?Oeuvre
    {
        return $this->oeuvre;
    }

    public function setOeuvre(?Oeuvre $oeuvre): static
    {
        $this->oeuvre = $oeuvre;

        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(?string $isbn): static
    {
        $this->isbn = $isbn;

        return $this;
    }

    public function getSupport(): ?Support
    {
        return $this->support;
    }

    public function setSupport(?Support $support): static
    {
        $this->support = $support;

        return $this;
    }

    public function getEditeur(): ?string
    {
        return $this->editeur;
    }

    public function setEditeur(?string $editeur): static
    {
        $this->editeur = $editeur;

        return $this;
    }

    public function getAnneePublication(): ?int
    {
        return $this->anneePublication;
    }

    public function setAnneePublication(?int $anneePublication): static
    {
        $this->anneePublication = $anneePublication;

        return $this;
    }

    public function getLangue(): ?string
    {
        return $this->langue;
    }

    public function setLangue(?string $langue): static
    {
        $this->langue = $langue;

        return $this;
    }

    public function getCouvertureUrl(): ?string
    {
        return $this->couvertureUrl;
    }

    public function setCouvertureUrl(?string $couvertureUrl): static
    {
        $this->couvertureUrl = $couvertureUrl;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s%s)', $this->oeuvre?->getTitre(), $this->support?->libelle(), $this->editeur ? ', '.$this->editeur : '');
    }
}
