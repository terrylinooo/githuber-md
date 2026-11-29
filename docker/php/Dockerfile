# Development tools image: Composer, PHPCS, PHPUnit.
#
# PHP_VERSION is 8.3 for the `php` service and 8.4 for `php84`, which only
# runs PHPUnit on the newer PHP.
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-cli

RUN apt-get update \
	&& apt-get install -y --no-install-recommends git unzip libzip-dev mariadb-client \
	&& docker-php-ext-install mysqli zip \
	&& rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ARG UID=1000
ARG GID=1000
RUN groupadd -g "${GID}" dev && useradd -m -u "${UID}" -g "${GID}" dev

ENV COMPOSER_HOME=/home/dev/.composer
USER dev
WORKDIR /app
