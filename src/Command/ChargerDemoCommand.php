<?php

namespace App\Command;

use App\Demo\Catalogue;
use App\Entity\Abonnement;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Formule;
use App\Entity\Oeuvre;
use App\Entity\Penalite;
use App\Entity\Personne;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Utilisateur;
use App\Enum\MotifPenalite;
use App\Enum\RoleContribution;
use App\Enum\StatutExemplaire;
use App\Enum\Support;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:charger-demo', description: 'Charge les données de démonstration dans une base vide')]
class ChargerDemoCommand extends Command
{
    private const MOT_DE_PASSE = 'demo1234';

    private ?string $hash = null;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io): int
    {
        if ($this->em->getRepository(Site::class)->count() > 0) {
            $io->note('La base contient déjà des données : rien n\'a été modifié.');

            return Command::SUCCESS;
        }

        $centre = $this->persist((new Site())->setNom('Médiathèque Centre')->setAdresse('12 avenue Hassan II, Agadir'));
        $quartier = $this->persist((new Site())->setNom('Médiathèque Talborjt')->setAdresse('5 rue de la Liberté, Agadir'));

        $standard = $this->formule('Standard', 3, 21, 1, 5000);
        $etendue = $this->formule('Étendue', 6, 28, 2, 10000);

        $this->utilisateur('admin@demo.test', 'Amina', 'Admin', ['ROLE_ADMIN']);
        $this->utilisateur('biblio@demo.test', 'Brahim', 'Biblio', ['ROLE_BIBLIOTHECAIRE']);

        $prenoms = ['Salma', 'Youssef', 'Khadija', 'Omar', 'Imane', 'Mehdi', 'Hajar', 'Anas', 'Nadia', 'Rachid'];
        $noms = ['Alaoui', 'Bennani', 'Idrissi', 'Tazi', 'Chafik', 'Amrani'];

        $adherents = [];
        for ($i = 0; $i < 60; ++$i) {
            $adherent = $this->utilisateur(sprintf('adherent%d@demo.test', $i + 1), $prenoms[$i % 10], $noms[intdiv($i, 10)], ['ROLE_ADHERENT']);
            $this->persist((new Abonnement())
                ->setUtilisateur($adherent)
                ->setFormule(0 === $i % 2 ? $standard : $etendue)
                ->setDateDebut(new \DateTimeImmutable('today -13 months'))
                ->setDateFin(new \DateTimeImmutable('today +11 months')));
            $adherents[] = $adherent;
        }

        mt_srand(2026); // mêmes données à chaque chargement

        $personnes = [];
        $editions = [];
        $exemplaires = [];
        $numero = 1;
        foreach (Catalogue::titres() as [$titre, $prenom, $nom, $code]) {
            $support = Support::from($code);
            $auteur = $personnes[$prenom.' '.$nom] ??= $this->persist((new Personne())->setPrenom($prenom)->setNom($nom));
            $oeuvre = $this->persist((new Oeuvre())->setTitre($titre)->addAuteur($auteur));

            // Une partie des livres existe en deux éditions
            $nbEditions = Support::Livre === $support && 0 === mt_rand(0, 2) ? 2 : 1;
            for ($i = 0; $i < $nbEditions; ++$i) {
                $edition = $this->persist((new Edition())
                    ->setOeuvre($oeuvre)
                    ->setSupport($support)
                    ->setEditeur(match ($support) {
                        Support::Livre => ['Gallimard', 'Le Livre de Poche'][$i],
                        Support::Bd => 'Casterman',
                        Support::Dvd => 'MK2',
                    })
                    ->setLangue('français'));
                $editions[] = $edition;

                if (Support::Dvd === $support) {
                    $this->persist((new Contribution())->setEdition($edition)->setPersonne($auteur)->setRole(RoleContribution::Realisateur));
                }

                $nbExemplaires = mt_rand(2, 5);
                for ($j = 0; $j < $nbExemplaires; ++$j) {
                    $site = 0 === $j % 2 ? $centre : $quartier;
                    $exemplaires[] = $this->persist((new Exemplaire())
                        ->setEdition($edition)
                        ->setCodeBarres(sprintf('MED-%05d', $numero++))
                        ->setSiteRattachement($site)
                        ->setSiteActuel($site));
                }
            }
        }

        // Historique : prêts rendus, certains en retard avec pénalité
        for ($i = 0; $i < 250; ++$i) {
            $debut = mt_rand(60, 360);
            $duree = mt_rand(5, 30);
            $pret = $this->pret(
                $adherents[mt_rand(0, \count($adherents) - 1)],
                $exemplaires[mt_rand(0, \count($exemplaires) - 1)],
                sprintf('-%d days', $debut),
                sprintf('-%d days', $debut - 21),
                sprintf('-%d days', $debut - $duree),
            );

            if ($duree > 21) {
                $this->persist((new Penalite())->setPret($pret)->setMotif(MotifPenalite::Retard)->setMontantCentimes(($duree - 21) * 100));
            }
        }

        // Prêts en cours (un exemplaire différent à chaque fois), dont certains en retard
        for ($i = 0; $i < 40; ++$i) {
            $debut = mt_rand(1, 35);
            $this->pret($adherents[$i % \count($adherents)], $exemplaires[$i * 5], sprintf('-%d days', $debut), sprintf('%+d days', 21 - $debut));
        }

        // Tous les exemplaires de la dernière édition sont sortis : une réservation attend
        $derniere = $editions[\count($editions) - 1];
        foreach ($exemplaires as $exemplaire) {
            if ($exemplaire->getEdition() === $derniere && StatutExemplaire::Disponible === $exemplaire->getStatut()) {
                $this->pret($adherents[mt_rand(40, 58)], $exemplaire, '-3 days', '+18 days');
            }
        }
        $this->persist((new Reservation())
            ->setUtilisateur($adherents[59])
            ->setEdition($derniere)
            ->setSiteRetrait($centre)
            ->setCreeLe(new \DateTimeImmutable('-1 day')));

        $this->em->flush();

        $io->success('Données chargées. Comptes : admin@demo.test, biblio@demo.test, adherent1@demo.test (mot de passe : '.self::MOT_DE_PASSE.')');

        return Command::SUCCESS;
    }

    /**
     * @template T of object
     *
     * @param T $objet
     *
     * @return T
     */
    private function persist(object $objet): object
    {
        $this->em->persist($objet);

        return $objet;
    }

    private function formule(string $nom, int $maxPrets, int $duree, int $maxProlongations, int $prix): Formule
    {
        return $this->persist((new Formule())
            ->setNom($nom)
            ->setMaxPrets($maxPrets)
            ->setDureePretJours($duree)
            ->setMaxProlongations($maxProlongations)
            ->setPrixCentimes($prix));
    }

    /** @param list<string> $roles */
    private function utilisateur(string $email, string $prenom, string $nom, array $roles): Utilisateur
    {
        $utilisateur = (new Utilisateur())->setEmail($email)->setPrenom($prenom)->setNom($nom)->setRoles($roles);
        $this->hash ??= $this->hasher->hashPassword($utilisateur, self::MOT_DE_PASSE);
        $utilisateur->setPassword($this->hash);

        return $this->persist($utilisateur);
    }

    private function pret(Utilisateur $adherent, Exemplaire $exemplaire, string $debut, string $prevu, ?string $retour = null): Pret
    {
        if (null === $retour) {
            $exemplaire->setStatut(StatutExemplaire::Emprunte);
        }

        return $this->persist((new Pret())
            ->setUtilisateur($adherent)
            ->setExemplaire($exemplaire)
            ->setDateEmprunt(new \DateTimeImmutable('today '.$debut))
            ->setDateRetourPrevue(new \DateTimeImmutable('today '.$prevu))
            ->setDateRetour($retour ? new \DateTimeImmutable('today '.$retour) : null));
    }
}
