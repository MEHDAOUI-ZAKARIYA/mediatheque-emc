#!/bin/sh
set -e
export APP_SECRET="${APP_SECRET:-$(php -r 'echo bin2hex(random_bytes(16));')}"
composer install --no-interaction
php bin/console importmap:install || echo "AVERTISSEMENT : assets JS non téléchargés"
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:charger-demo
chown -R www-data:www-data var
exec apache2-foreground
