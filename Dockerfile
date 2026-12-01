# Development image: PHP 8.3 + CodeIgniter 4 appstarter + this project's overlay (applied at start).
FROM php:8.3-cli-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
      git unzip gettext-base postgresql-client libicu-dev libpq-dev libzip-dev libonig-dev \
 && docker-php-ext-install intl pgsql pdo_pgsql zip mbstring \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN printf 'upload_max_filesize=20M\npost_max_size=110M\nmax_file_uploads=20\nmemory_limit=256M\n' > /usr/local/etc/php/conf.d/mziki.ini

RUN composer create-project codeigniter4/appstarter /var/www/app --no-interaction --prefer-dist
COPY docker/env.template /opt/env.template
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

WORKDIR /var/www/app
EXPOSE 8080
CMD ["/entrypoint.sh"]
