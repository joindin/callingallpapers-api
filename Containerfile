# base: what the API needs at runtime.
# dev:  base + Composer and tools for running the tests.
# A production stage follows with the API update.

FROM php:8.6-cli-trixie AS base

# mbstring needs the oniguruma library. Build with the -dev package,
# then keep only the runtime library.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install mbstring \
    && apt-mark manual libonig5 \
    && apt-get purge -y --auto-remove libonig-dev \
    && rm -rf /var/lib/apt/lists/*

# pdo_sqlite, dom and xml are part of the image.
RUN php -m | grep -qx pdo_sqlite \
    && php -m | grep -qx mbstring

FROM base AS dev

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.11 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app
