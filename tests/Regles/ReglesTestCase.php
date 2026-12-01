<?php

namespace App\Tests\Regles;

use App\Entity\Abonnement;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Penalite;
use App\Entity\Pret;
use App\Entity\Site;
use App\Entity\Utilisateur;
use App\Enum\Support;
use App\Service\PretService;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/**
 * Chaque test crée ses données dans une transaction annulée à la fin : la base reste intacte.
 */
abstract class ReglesTestCase extends KernelTestCase
{
    use ClockSensitiveTrait;

    protected EntityManagerInterface $em;
    protected PretService $prets;
    protected ReservationService $reservations;
    protected Site $centre;
    protected Site $annexe;
    protected Formule $formule;
    protected Edition $edition;

    protected function setUp(): void
    {
        static::mockTime('2026-03-02 10:00:00');
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->prets = static::getContainer()->get(PretService::class);
        $this->reservations = static::getContainer()->get(ReservationService::class);

        $this->centre = $this->enregistrer((new Site())->setNom('Centre test')->setAdresse('1'));
        $this->annexe = $this->enregistrer((new Site())->setNom('Annexe test')->setAdresse('2'));
        $this->formule = $this->enregistrer((new Formule())
            ->setNom('Test')->setMaxPrets(2)->setDureePretJours(14)->setMaxProlongations(1)->setPrixCentimes(0));
        $oeuvre = $this->enregistrer((new Oeuvre())->setTitre('Document de test'));
        $this->edition = $this->enregistrer((new Edition())->setOeuvre($oeuvre)->setSupport(Support::Livre));
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    protected function adherent(bool $abonne = true): Utilisateur
    {
        $adherent = (new Utilisateur())->setEmail(bin2hex(random_bytes(6)).'@test.test')
            ->setNom('Test')->setPrenom('Test')->setPassword('inutilise');
        $this->enregistrer($adherent);

        if ($abonne) {
            $this->enregistrer((new Abonnement())->setUtilisateur($adherent)->setFormule($this->formule)
                ->setDateDebut(new \DateTimeImmutable('2026-01-01'))->setDateFin(new \DateTimeImmutable('2026-12-31')));
        }
        $this->em->flush();

        return $adherent;
    }

    protected function exemplaire(?Site $site = null): Exemplaire
    {
        $site ??= $this->centre;
        $exemplaire = $this->enregistrer((new Exemplaire())->setEdition($this->edition)
            ->setCodeBarres('T-'.bin2hex(random_bytes(6)))->setSiteRattachement($site)->setSiteActuel($site));
        $this->em->flush();

        return $exemplaire;
    }

    /** @return list<array{string, int}> motif et montant des pénalités du prêt */
    protected function penalites(Pret $pret): array
    {
        return array_map(
            static fn (Penalite $p): array => [$p->getMotif()->value, $p->getMontantCentimes()],
            $this->em->getRepository(Penalite::class)->findBy(['pret' => $pret], ['id' => 'ASC']),
        );
    }

    /**
     * @template T of object
     *
     * @param T $objet
     *
     * @return T
     */
    private function enregistrer(object $objet): object
    {
        $this->em->persist($objet);

        return $objet;
    }
}
