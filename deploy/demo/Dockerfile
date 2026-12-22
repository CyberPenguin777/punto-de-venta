FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libzip-dev \
        libicu-dev \
        libonig-dev \
        libsqlite3-dev \
        unzip \
        git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        gd \
        intl \
        pdo_sqlite \
        zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . /var/www/html

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

# Generar archivos *-local.php para el entorno SQLite de demostración
RUN php -r ' \
    $key = bin2hex(random_bytes(16)); \
    $db = "<?php\nreturn [\n    \"components\" => [\n        \"db\" => [\n            \"class\" => yii\\db\\Connection::class,\n            \"dsn\" => \"sqlite:\" . dirname(__DIR__, 2) . \"/deploy/demo/demo.sqlite\",\n            \"charset\" => \"utf8\",\n        ],\n    ],\n];\n"; \
    file_put_contents("common/config/main-local.php", $db); \
    $req = "<?php\nreturn [\n    \"components\" => [\n        \"request\" => [\n            \"cookieValidationKey\" => \"" . $key . "\",\n        ],\n    ],\n];\n"; \
    file_put_contents("backend/config/main-local.php", $req); \
    file_put_contents("frontend/config/main-local.php", $req); \
    $empty = "<?php\nreturn [];\n"; \
    file_put_contents("common/config/params-local.php", $empty); \
    file_put_contents("backend/config/params-local.php", $empty); \
    file_put_contents("frontend/config/params-local.php", $empty); \
    file_put_contents("console/config/params-local.php", $empty); \
'

# Crear base de datos SQLite ficticia para la demo
RUN php deploy/demo/build_demo_db.php \
    && mkdir -p backend/runtime frontend/runtime backend/web/assets frontend/web/assets \
    && chown -R www-data:www-data backend/runtime frontend/runtime backend/web/assets frontend/web/assets deploy/demo/demo.sqlite \
    && chmod 664 deploy/demo/demo.sqlite

ENV APACHE_DOCUMENT_ROOT=/var/www/html/backend/web
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY deploy/demo/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENV DEMO_MODE=true
EXPOSE 8080

CMD ["/usr/local/bin/entrypoint.sh"]
