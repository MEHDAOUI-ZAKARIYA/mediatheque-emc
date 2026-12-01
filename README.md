# Médiathèques : gestion d'un réseau de médiathèques

PFE Challenge EMC, **sujet 4**. Application web Symfony 7.4 / MySQL 8 pour deux médiathèques de quartier : catalogue, adhérents, prêts, réservations avec file d'attente, pénalités et transferts entre sites.

**Pourquoi ce sujet :** les règles métier (file d'attente, transferts, pénalités) sont assez riches pour être testées sérieusement, et le domaine est clair. Le choix est détaillé dans la note conceptuelle.

## Lancer le projet

```bash
git clone https://github.com/MEHDAOUI-ZAKARIYA/mediatheque-emc.git
cd mediatheque-emc
docker compose up --build
```

Puis http://localhost:8080 (compter 3 à 6 minutes au premier démarrage). Comptes de démonstration, tests et dépannage : voir [INSTALL.md](INSTALL.md).

Connexion rapide : `biblio@demo.test` / `demo1234`.

## Niveaux atteints

| Niveau | Contenu | État |
|---|---|---|
| 1. Modéliser | 13 entités, migration MySQL, données de démonstration réalistes, back-office EasyAdmin | Fait |
| 2. Règles | Prêts, retours, prolongations, file de réservation, transferts entre sites, pénalités, transactions et verrous, tests | Fait |
| 3. Produit | Comptes et rôles (adhérent, bibliothécaire, administrateur), catalogue public avec recherche, espace adhérent, guichet, statistiques | Fait |
| 4. API externe | Création de fiches par ISBN via Open Library, à l'unité et par lot | Fait |
| 5. Livrer | `docker compose up`, migrations et données automatiques, INSTALL.md | Fait |

## Ce qui fonctionne

- **Catalogue :** œuvre, édition, exemplaire ; auteurs, traducteurs, illustrateurs ; recherche par titre, auteur ou ISBN.
- **Circulation :** limite de prêts et durée selon la formule d'abonnement ; prolongation refusée en retard, au maximum autorisé ou si quelqu'un attend ; retour sur n'importe quel site.
- **Réservations :** file par date, mise de côté de 5 jours à partir de la disponibilité sur le site de retrait, expiration automatique du délai (commande ou bouton), transfert si l'exemplaire est sur l'autre site.
- **Pénalités :** retard (1 DH par jour, plafonné à 50 DH), perte, dégradation ; montants en centimes.
- **Accès :** un adhérent ne voit et ne modifie que ses propres données ; le personnel passe par le back-office.
- **Statistiques :** taux de rotation par support, documents les plus empruntés, documents jamais empruntés.
- **Import Open Library :** ISBN-10 et ISBN-13 contrôlés, une fiche existante n'est jamais modifiée, données incomplètes signalées.

## Ce qui reste à faire

- Lancer automatiquement l'expiration des réservations chaque jour (aujourd'hui : commande `app:expirer-reservations` ou bouton du guichet).
- Notifications par e-mail : retards, réservation disponible.
- Inscription en ligne des adhérents et paiement des pénalités en ligne (aujourd'hui : comptes créés par le personnel, paiement enregistré au guichet).
- Tester les verrous contre des accès réellement simultanés : ils sont écrits mais seulement vérifiés séquentiellement.
- Les prêts, réservations, pénalités et transferts sont en lecture seule dans le back-office : les opérations passent par le guichet, pour ne pas contourner les règles.
- Une pénalité impayée ne bloque pas un nouveau prêt (choix à confirmer avec la médiathèque).

## Organisation du code

| Dossier | Rôle |
|---|---|
| `src/Entity`, `src/Enum` | Modèle de données et statuts |
| `src/Service` | Règles métier : `PretService`, `ReservationService`, `FileAttente`, `Tarifs`, `Statistiques` |
| `src/OpenLibrary` | Client de l'API, contrôle des ISBN, import |
| `src/Controller` | Pages publiques, espace adhérent ; `Admin/` : back-office, guichet, import, statistiques |
| `src/Command` | Données de démonstration, expiration des réservations |
| `tests/` | `Regles/` (métier), `OpenLibrary/`, `Fonctionnel/` (accès et pages) |
| `docs/` | `MODELE.md` (modèle, diagramme Mermaid), `DECISIONS.md` (journal des décisions) |

## Tests

```bash
docker compose exec app php vendor/bin/phpunit
```

Plus de 90 tests : règles métier (prêts, réservations, transferts, pénalités), ISBN, client Open Library avec réponses simulées, import, droits d'accès et pages.

## Documentation

- [docs/MODELE.md](docs/MODELE.md) : modèle de données et choix de conception
- [docs/DECISIONS.md](docs/DECISIONS.md) : réponses aux questions du sujet et décisions datées
- [INSTALL.md](INSTALL.md) : installation, comptes, dépannage

## Usage de l'IA

Le code a été écrit avec l'assistant Claude (Anthropic) et relu, testé et corrigé par l'auteur. Les commits concernés portent un trailer `Co-Authored-By`. Les traces sont jointes au rendu.
