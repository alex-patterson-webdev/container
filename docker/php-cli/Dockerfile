FROM php:8.4-cli

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

ARG PHP_CLI_UID=1000
ARG PHP_CLI_GID=1000

RUN groupadd --gid "${PHP_CLI_GID}" app \
    && useradd --uid "${PHP_CLI_UID}" --gid "${PHP_CLI_GID}" --create-home --shell /bin/sh app

USER app
WORKDIR /workspace
