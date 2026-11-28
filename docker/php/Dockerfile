# Development tools image: Composer, PHPCS, PHPUnit.
FROM php:8.3-cli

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
