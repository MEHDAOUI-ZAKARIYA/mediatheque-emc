<?php

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Le bibliothécaire gère uniquement les comptes adhérents ; l'administrateur gère tous les comptes.
 *
 * @extends AbstractCrudController<Utilisateur>
 */
class UtilisateurCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Utilisateur::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Compte')
            ->setEntityLabelInPlural('Adhérents et comptes')
            ->setDefaultSort(['nom' => 'ASC'])
            ->setSearchFields(['nom', 'prenom', 'email'])
            ->setEntityPermission(new Expression('is_granted("ROLE_ADMIN") or null === subject or "ROLE_ADHERENT" in subject.getRoles()'));
    }

    public function configureActions(Actions $actions): Actions
    {
        // Un compte porte un historique de prêts : on ne le supprime pas.
        return $actions->disable(Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('prenom', 'Prénom');
        yield TextField::new('nom');
        yield EmailField::new('email', 'E-mail');
        yield ChoiceField::new('roles', 'Rôles')
            ->setChoices(['Adhérent' => 'ROLE_ADHERENT', 'Bibliothécaire' => 'ROLE_BIBLIOTHECAIRE', 'Administrateur' => 'ROLE_ADMIN'])
            ->allowMultipleChoices()
            ->setPermission('ROLE_ADMIN');

        $motDePasse = TextField::new('motDePasseEnClair', 'Mot de passe (8 caractères minimum)')
            ->setFormType(PasswordType::class)
            ->onlyOnForms();

        if (Crud::PAGE_NEW === $pageName) {
            $motDePasse->setRequired(true)->setFormTypeOption('constraints', [new NotBlank()]);
        } else {
            $motDePasse->setRequired(false)->setHelp('Laisser vide pour ne pas le changer.');
        }

        yield $motDePasse;
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            $entityInstance->setRoles(['ROLE_ADHERENT']);
        }

        $this->hacherMotDePasse($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->hacherMotDePasse($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function hacherMotDePasse(Utilisateur $utilisateur): void
    {
        $motDePasse = $utilisateur->getMotDePasseEnClair();

        if (null !== $motDePasse && '' !== $motDePasse) {
            $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));
            $utilisateur->eraseCredentials();
        }
    }
}
