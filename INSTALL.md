# Installation

Application de gestion d'un réseau de médiathèques (Symfony 7.4, PHP 8.4, MySQL 8.4), livrée avec un environnement Docker complet.

## Prérequis

- **Docker Engine 24 ou plus** avec **Docker Compose v2** (la commande `docker compose`, sans tiret). Docker Desktop convient sous Windows et macOS.
- **Git**.
- Le **port 8080** libre sur votre machine (modifiable, voir le dépannage).
- Une **connexion Internet au premier lancement** : images Docker, paquets PHP (Composer) et fichiers JavaScript sont téléchargés.
- Environ 2 Go d'espace disque.

Rien d'autre à installer : PHP, Apache et MySQL tournent dans les conteneurs.

## Installation

```bash
git clone https://github.com/MEHDAOUI-ZAKARIYA/mediatheque-emc.git
cd mediatheque-emc
docker compose up --build
```

**Le premier démarrage dure 3 à 6 minutes** : construction de l'image, puis installation des dépendances. Les lancements suivants prennent quelques secondes.

L'application est prête quand le journal affiche une ligne contenant `resuming normal operations` (Apache). Les migrations et les données de démonstration sont appliquées automatiquement, aucune autre commande n'est nécessaire.

Ouvrez ensuite **http://localhost:8080**.

Pour lancer en arrière-plan : `docker compose up --build -d`, puis `docker compose logs -f app` pour suivre le démarrage.

## Comptes de démonstration

Mot de passe de tous les comptes : **`demo1234`**

| Compte | Rôle | Ce qu'il peut faire |
|---|---|---|
| `admin@demo.test` | Administrateur | Tout, y compris sites, formules et comptes du personnel |
| `biblio@demo.test` | Bibliothécaire | Catalogue, adhérents, guichet (prêts, retours, réservations), import ISBN, statistiques |
| `adherent1@demo.test` à `adherent60@demo.test` | Adhérent | Espace personnel : prêts, réservations, prolongations, historique |

Le catalogue (http://localhost:8080/catalogue) est public. Le back-office est sur http://localhost:8080/admin.

Les données de démonstration contiennent 2 sites, environ 80 documents (livres, BD, DVD), plus de 300 exemplaires, 60 adhérents, un historique de prêts, des prêts en retard avec pénalités et une réservation en attente.

## Lancer les tests

L'application doit être démarrée.

```bash
docker compose exec app php vendor/bin/phpunit
```

Les tests utilisent une base séparée (`mediatheque_test`), créée et alimentée au démarrage. Les appels à Open Library y sont simulés : aucun accès réseau n'est nécessaire.

## Commandes utiles

```bash
# Clôturer les mises de côté dépassées (5 jours) et servir les réservants suivants
docker compose exec app php bin/console app:expirer-reservations

# Recharger les données de démonstration dans une base vide
docker compose exec app php bin/console app:charger-demo

# Arrêter l'application (les données sont conservées)
docker compose down

# Tout effacer et repartir de zéro (base de données comprise)
docker compose down -v
```

## Dépannage

**`TLS handshake timeout` ou `network is unreachable` pendant la construction.**
Docker n'arrive pas à joindre Docker Hub. Vérifiez votre connexion, changez de réseau si besoin et relancez `docker compose up --build`.

**Le port 8080 est déjà utilisé** (`port is already allocated`).
Choisissez un autre port : `APP_PORT=8081 docker compose up --build`, puis ouvrez http://localhost:8081.

**La page ne répond pas juste après `docker compose up`.**
Le démarrage n'est pas terminé. Attendez la ligne `resuming normal operations` dans `docker compose logs app`.

**Erreur `@hotwired/turbo vendor asset is missing` dans le back-office, ou tests du back-office en échec.**
Le téléchargement des fichiers JavaScript a échoué pendant le démarrage (avertissement « assets JS non téléchargés »). Avec une connexion qui fonctionne :
```bash
docker compose exec app php bin/console importmap:install
```

**Erreur `Unknown database 'mediatheque_test'` lors des tests.**
Le volume de la base date d'une version précédente. Repartez de zéro : `docker compose down -v`, puis `docker compose up --build`.

**Sous Windows : `exec: ... no such file` ou `\r` dans le journal.**
Les fins de ligne du script de démarrage ont été converties. Le dépôt impose le format Unix (`.gitattributes`) : clonez de nouveau le dépôt, ou lancez `git config core.autocrlf false` avant le clone.

**Les fichiers créés par Docker appartiennent à `root` (Linux).**
Les dossiers `vendor/`, `var/` et `public/bundles/` sont créés par le conteneur. Pour les récupérer : `sudo chown -R $USER:$USER .`

**Le message `AH00558 ... fully qualified domain name` d'Apache.**
Un simple avertissement, sans effet.

## Sans Docker (facultatif)

Il faut PHP 8.2 ou plus avec les extensions `pdo_mysql`, `intl`, `zip`, Composer et un MySQL 8 accessible.

```bash
composer install
cp .env.example .env.local        # adaptez DATABASE_URL, définissez APP_SECRET
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate -n
php bin/console app:charger-demo
php -S localhost:8000 -t public
```
