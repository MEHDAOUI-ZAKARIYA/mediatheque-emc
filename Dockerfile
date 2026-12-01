FROM php:8.4-apache
RUN apt-get update && apt-get install -y git unzip libicu-dev libzip-dev \
    && docker-php-ext-install pdo_mysql intl zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
RUN git config --system --add safe.directory /var/www/html
WORKDIR /var/www/html
# Le script de démarrage est lancé depuis le dossier du projet (voir compose.yaml).
