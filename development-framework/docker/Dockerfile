FROM node:22-bookworm-slim AS node
FROM composer/composer:2-bin AS composer
FROM php:8.3-cli-bookworm
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
COPY --from=composer /composer /usr/local/bin/composer
RUN --mount=type=secret,id=ca,mode=0444,target=/etc/ssl/certs/ca-certificates.crt NODE_EXTRA_CA_CERTS=/etc/ssl/certs/ca-certificates.crt; export NODE_EXTRA_CA_CERTS; sed -i "s/http:/https:/g" /etc/apt/sources.list.d/debian.sources && apt-get update && apt-get install -y --no-install-recommends unzip git && \
    node /usr/local/lib/node_modules/npm/bin/npm-cli.js install -g --ignore-scripts eslint@9.39.5
WORKDIR /tools
RUN --mount=type=secret,id=ca,mode=0444,target=/etc/ssl/certs/ca-certificates.crt composer require --no-interaction --no-plugins --no-scripts phpstan/phpstan:2.4.0 vimeo/psalm:6.21.5 phpunit/phpunit:12.5.50
ENV PATH="/tools/vendor/bin:${PATH}"
WORKDIR /project
CMD ["bash","development-framework/scripts/quality.sh"]
