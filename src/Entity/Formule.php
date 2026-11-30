<?php

namespace App\Entity;

use App\Repository\FormuleRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FormuleRepository::class)]
class Formule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nom = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $maxPrets = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $dureePretJours = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $maxProlongations = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $prixCentimes = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getMaxPrets(): ?int
    {
        return $this->maxPrets;
    }

    public function setMaxPrets(?int $maxPrets): static
    {
        $this->maxPrets = $maxPrets;

        return $this;
    }

    public function getDureePretJours(): ?int
    {
        return $this->dureePretJours;
    }

    public function setDureePretJours(?int $dureePretJours): static
    {
        $this->dureePretJours = $dureePretJours;

        return $this;
    }

    public function getMaxProlongations(): ?int
    {
        return $this->maxProlongations;
    }

    public function setMaxProlongations(?int $maxProlongations): static
    {
        $this->maxProlongations = $maxProlongations;

        return $this;
    }

    public function getPrixCentimes(): ?int
    {
        return $this->prixCentimes;
    }

    public function setPrixCentimes(?int $prixCentimes): static
    {
        $this->prixCentimes = $prixCentimes;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->nom;
    }
}
