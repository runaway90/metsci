# ── Dev ───────────────────────────────────────────────────────────────────────
FROM php:8.2-cli AS dev

RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libxml2-dev libicu-dev libzip-dev \
    librabbitmq-dev libssl-dev curl \
    && docker-php-ext-install pdo pdo_pgsql intl zip opcache bcmath \
    && pecl install amqp redis \
    && docker-php-ext-enable amqp redis \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000
ENTRYPOINT ["/entrypoint.sh"]


# ── Stage: PHP dependencies (no dev) ─────────────────────────────────────────
FROM composer:2 AS php-deps

WORKDIR /app
COPY composer.json composer.lock symfony.lock ./

RUN composer install \
    --no-dev \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader \
    --classmap-authoritative \
    --no-interaction \
    --ignore-platform-reqs

# Run post-install scripts that don't need DB
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --ignore-platform-reqs


# ── Stage: Frontend assets ────────────────────────────────────────────────────
FROM node:22-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci --prefer-offline

COPY assets/ assets/
COPY vite.config.js ./

RUN npm run build


# ── Production ────────────────────────────────────────────────────────────────
FROM php:8.2-fpm AS prod

# System packages: nginx, supervisor, same PHP extensions as dev
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx supervisor \
    libpq-dev libxml2-dev libicu-dev libzip-dev \
    librabbitmq-dev libssl-dev \
    && docker-php-ext-install pdo pdo_pgsql intl zip opcache bcmath \
    && pecl install amqp redis \
    && docker-php-ext-enable amqp redis \
    && rm -rf /var/lib/apt/lists/*

# PHP-FPM config — replace default pool and remove Docker override
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
RUN rm -f /usr/local/etc/php-fpm.d/zz-docker.conf

# PHP production ini
COPY docker/php-prod.ini /usr/local/etc/php/conf.d/99-prod.ini

# Nginx config
COPY docker/nginx.conf /etc/nginx/nginx.conf
RUN rm -f /etc/nginx/sites-enabled/default

# Supervisor config
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

WORKDIR /app

# Copy app source (excludes everything in .dockerignore)
COPY --chown=www-data:www-data . .

# Override with production vendor (no dev deps, optimized autoloader)
COPY --from=php-deps --chown=www-data:www-data /app/vendor ./vendor

# Override with built frontend assets
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Ensure writable directories exist with correct ownership
RUN mkdir -p var/cache var/log var/share \
    && chown -R www-data:www-data var/ \
    && chmod -R 775 var/ \
    && chown -R www-data:www-data public/

# Production entrypoint
COPY docker/entrypoint-prod.sh /entrypoint-prod.sh
RUN chmod +x /entrypoint-prod.sh

EXPOSE 80
ENTRYPOINT ["/entrypoint-prod.sh"]
