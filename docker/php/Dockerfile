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

# Strauss copies the runtime Composer packages into vendor-prefixed/ under
# names of the plugin's own (composer.json, extra.strauss), so another
# plugin's copy of the same library cannot take their place.
ARG STRAUSS_VERSION=0.32.0
ARG STRAUSS_SHA256=9315eda6276c0dc1bf4f485109762346e240c52ca874fde600876d132a061a93
RUN curl -fsSL -o /usr/local/bin/strauss "https://github.com/BrianHenryIE/strauss/releases/download/${STRAUSS_VERSION}/strauss.phar" \
	&& echo "${STRAUSS_SHA256}  /usr/local/bin/strauss" | sha256sum -c - \
	&& chmod +x /usr/local/bin/strauss

ARG UID=1000
ARG GID=1000
RUN groupadd -g "${GID}" dev && useradd -m -u "${UID}" -g "${GID}" dev

ENV COMPOSER_HOME=/home/dev/.composer
USER dev
WORKDIR /app
