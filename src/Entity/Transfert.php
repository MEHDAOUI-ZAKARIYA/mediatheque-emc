<?php

namespace App\Entity;

use App\Repository\TransfertRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TransfertRepository::class)]
class Transfert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Exemplaire $exemplaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Site $siteDepart = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Site $siteArrivee = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $expedieLe = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $recuLe = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getExemplaire(): ?Exemplaire
    {
        return $this->exemplaire;
    }

    public function setExemplaire(?Exemplaire $exemplaire): static
    {
        $this->exemplaire = $exemplaire;

        return $this;
    }

    public function getSiteDepart(): ?Site
    {
        return $this->siteDepart;
    }

    public function setSiteDepart(?Site $siteDepart): static
    {
        $this->siteDepart = $siteDepart;

        return $this;
    }

    public function getSiteArrivee(): ?Site
    {
        return $this->siteArrivee;
    }

    public function setSiteArrivee(?Site $siteArrivee): static
    {
        $this->siteArrivee = $siteArrivee;

        return $this;
    }

    public function getExpedieLe(): ?\DateTimeImmutable
    {
        return $this->expedieLe;
    }

    public function setExpedieLe(?\DateTimeImmutable $expedieLe): static
    {
        $this->expedieLe = $expedieLe;

        return $this;
    }

    public function getRecuLe(): ?\DateTimeImmutable
    {
        return $this->recuLe;
    }

    public function setRecuLe(?\DateTimeImmutable $recuLe): static
    {
        $this->recuLe = $recuLe;

        return $this;
    }

    #[Assert\IsTrue(message: 'Les sites de départ et d\'arrivée doivent être différents.')]
    public function isTrajetValide(): bool
    {
        return null === $this->siteDepart || $this->siteDepart !== $this->siteArrivee;
    }

    public function __toString(): string
    {
        return sprintf('%s : %s → %s', $this->exemplaire, $this->siteDepart, $this->siteArrivee);
    }
}
