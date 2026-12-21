FROM php:8.6-apache@sha256:2d32fba858407e43fb6693f2c90054dede2f4277c74380910c4482f4091491ac AS runtime

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libonig-dev \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql mbstring \
    && a2enmod rewrite headers

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/development.ini

WORKDIR /var/www/html

# PHP CS Fixer currently supports syntax through PHP 8.5. Keep its CLI isolated.
FROM php:8.5-cli-trixie@sha256:50449b46baf90d8009a86cfd34d166d89c9a1b04cb44450f9e736dd9bde541bb AS style
RUN docker-php-ext-install pdo_mysql \
    && mkdir -p /opt/style/conf.d \
    && cp /usr/local/bin/php /opt/style/php \
    && cp "$(php-config --extension-dir)/pdo_mysql.so" /opt/style/pdo_mysql.so \
    && echo 'extension=/opt/style/pdo_mysql.so' > /opt/style/conf.d/pdo_mysql.ini

FROM runtime AS development

# PHP 8.6 images no longer ship PECL. Pin the PHP 8.6-compatible extension sources.
ADD --checksum=sha256:29e9a0ef0e717305c98aac05b1530dba2c3f05caf7ecdd3f9db50faf51ef1073 \
    https://codeload.github.com/krakjoe/pcov/tar.gz/3795c08561d69ca7f55f693492de59a65a6a182d /tmp/pcov.tgz
ADD --checksum=sha256:5f464dfbba2f2aec384f9a10cb42cbfb2b3c07274b70491c46080b707271fcde \
    https://xdebug.org/files/xdebug-3.6.0alpha1.tgz /tmp/xdebug.tgz
RUN set -eu; \
    docker-php-source extract; \
    for extension in pcov xdebug; do \
        mkdir "/usr/src/php/ext/$extension"; \
        tar -xzf "/tmp/$extension.tgz" --strip-components=1 -C "/usr/src/php/ext/$extension"; \
        rm "/tmp/$extension.tgz"; \
    done; \
    docker-php-ext-install -j2 pcov xdebug; \
    docker-php-source delete; \
    php -r 'exit(extension_loaded("pcov") && extension_loaded("xdebug") ? 0 : 1);'
COPY --from=composer:2@sha256:ca11f643d7791ebdd90a34fc20caf11380d434007ae539a9ea75cd9212e13dca /usr/bin/composer /usr/local/bin/composer
COPY docker/pcov.ini /usr/local/etc/php/conf.d/pcov.ini
COPY docker/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini

COPY --from=style /opt/style /opt/style
RUN PHP_INI_SCAN_DIR=/opt/style/conf.d /opt/style/php -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);'
