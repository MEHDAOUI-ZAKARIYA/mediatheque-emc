<?php

namespace App\Command;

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

        $adherents = [];
        foreach ([['Salma', 'Alaoui'], ['Youssef', 'Bennani'], ['Khadija', 'Idrissi'], ['Omar', 'Tazi']] as $i => [$prenom, $nom]) {
            $adherent = $this->utilisateur(sprintf('adherent%d@demo.test', $i + 1), $prenom, $nom, ['ROLE_ADHERENT']);
            $this->persist((new Abonnement())
                ->setUtilisateur($adherent)
                ->setFormule(0 === $i % 2 ? $standard : $etendue)
                ->setDateDebut(new \DateTimeImmutable('today -2 months'))
                ->setDateFin(new \DateTimeImmutable('today +10 months')));
            $adherents[] = $adherent;
        }

        // [titre, année, prénom auteur, nom auteur, support, éditeur]
        $catalogue = [
            ['Les Misérables', 1862, 'Victor', 'Hugo', Support::Livre, 'Gallimard'],
            ['Le Comte de Monte-Cristo', 1844, 'Alexandre', 'Dumas', Support::Livre, 'Le Livre de Poche'],
            ['L\'Étranger', 1942, 'Albert', 'Camus', Support::Livre, 'Gallimard'],
            ['La Boîte à merveilles', 1954, 'Ahmed', 'Sefrioui', Support::Livre, 'Seuil'],
            ['Le Passé simple', 1954, 'Driss', 'Chraïbi', Support::Livre, 'Denoël'],
            ['Persepolis', 2000, 'Marjane', 'Satrapi', Support::Bd, 'L\'Association'],
            ['Le Lotus bleu', 1936, null, 'Hergé', Support::Bd, 'Casterman'],
            ['Les Temps modernes', 1936, 'Charlie', 'Chaplin', Support::Dvd, 'MK2'],
        ];

        $exemplaires = [];
        $editions = [];
        $numero = 1;
        foreach ($catalogue as [$titre, $annee, $prenom, $nom, $support, $editeur]) {
            $auteur = $this->persist((new Personne())->setPrenom($prenom)->setNom($nom));
            $oeuvre = $this->persist((new Oeuvre())->setTitre($titre)->setAnneeCreation($annee)->addAuteur($auteur));
            $edition = $this->persist((new Edition())->setOeuvre($oeuvre)->setSupport($support)->setEditeur($editeur)->setLangue('français'));
            $editions[] = $edition;

            if (Support::Dvd === $support) {
                $this->persist((new Contribution())->setEdition($edition)->setPersonne($auteur)->setRole(RoleContribution::Realisateur));
            }

            foreach ([$centre, $quartier] as $site) {
                $exemplaires[] = $this->persist((new Exemplaire())
                    ->setEdition($edition)
                    ->setCodeBarres(sprintf('MED-%05d', $numero++))
                    ->setSiteRattachement($site)
                    ->setSiteActuel($site));
            }
        }

        // Un prêt en cours, un prêt en retard, un prêt rendu en retard avec pénalité
        $this->pret($adherents[0], $exemplaires[0], '-5 days', '+16 days');
        $this->pret($adherents[1], $exemplaires[2], '-30 days', '-9 days');
        $ancien = $this->pret($adherents[2], $exemplaires[4], '-40 days', '-19 days', '-15 days');
        $this->persist((new Penalite())->setPret($ancien)->setMotif(MotifPenalite::Retard)->setMontantCentimes(400));

        // Les deux exemplaires de la dernière édition sont sortis : une réservation attend
        $this->pret($adherents[0], $exemplaires[14], '-3 days', '+18 days');
        $this->pret($adherents[1], $exemplaires[15], '-3 days', '+25 days');
        $this->persist((new Reservation())
            ->setUtilisateur($adherents[3])
            ->setEdition($editions[7])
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
        $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, self::MOT_DE_PASSE));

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
