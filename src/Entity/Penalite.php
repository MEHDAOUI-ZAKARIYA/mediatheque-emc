<?php

namespace App\Entity;

use App\Enum\MotifPenalite;
use App\Repository\PenaliteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PenaliteRepository::class)]
class Penalite
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Pret $pret = null;

    #[ORM\Column(length: 20, enumType: MotifPenalite::class)]
    #[Assert\NotNull]
    private ?MotifPenalite $motif = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private ?int $montantCentimes = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $payeeLe = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPret(): ?Pret
    {
        return $this->pret;
    }

    public function setPret(?Pret $pret): static
    {
        $this->pret = $pret;

        return $this;
    }

    public function getMotif(): ?MotifPenalite
    {
        return $this->motif;
    }

    public function setMotif(?MotifPenalite $motif): static
    {
        $this->motif = $motif;

        return $this;
    }

    public function getMontantCentimes(): ?int
    {
        return $this->montantCentimes;
    }

    public function setMontantCentimes(?int $montantCentimes): static
    {
        $this->montantCentimes = $montantCentimes;

        return $this;
    }

    public function getPayeeLe(): ?\DateTimeImmutable
    {
        return $this->payeeLe;
    }

    public function setPayeeLe(?\DateTimeImmutable $payeeLe): static
    {
        $this->payeeLe = $payeeLe;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s (%.2f DH)', $this->motif?->libelle(), (int) $this->montantCentimes / 100);
    }
}
