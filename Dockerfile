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
