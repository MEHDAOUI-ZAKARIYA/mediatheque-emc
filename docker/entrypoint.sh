#!/bin/sh
# Démarrage du conteneur : dépendances, base de données, données de démonstration, serveur web.
set -e

# Pas de secret dans le dépôt : un secret est généré à chaque démarrage s'il n'est pas fourni.
export APP_SECRET="${APP_SECRET:-$(php -r 'echo bin2hex(random_bytes(16));')}"

composer install --no-interaction --no-progress
php bin/console importmap:install || echo "AVERTISSEMENT : assets JS non téléchargés (réseau ?). Relancez : docker compose exec app php bin/console importmap:install"

# Base de l'application, puis base des tests : même schéma, mêmes données (la commande ne recharge jamais deux fois).
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:charger-demo
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=test
php bin/console app:charger-demo --env=test

chown -R www-data:www-data var
exec apache2-foreground
