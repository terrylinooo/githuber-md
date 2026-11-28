# PHPUnit on the minimum PHP (docs/architecture.md P5 item 7).
#
# Only the mysqli extension is added: Debian 11's security archive, on which
# php:7.4-cli is built, no longer serves packages, so apt cannot install the
# tools of docker/php here. Composer runs in the main tools image instead
# (tests/compat/composer.json pins the platform to PHP 7.4).
FROM php:7.4-cli

RUN docker-php-ext-install mysqli

ARG UID=1000
ARG GID=1000
RUN groupadd -g "${GID}" dev && useradd -m -u "${UID}" -g "${GID}" dev

USER dev
WORKDIR /app
