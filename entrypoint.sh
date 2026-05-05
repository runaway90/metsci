#!/bin/bash
set -e

if [ ! -f composer.json ]; then
    echo "No composer.json found"
    exit 1
fi

composer install --no-interaction --prefer-dist

if [ -f package.json ] && [ ! -d node_modules ]; then
    npm install
fi

php bin/console doctrine:migrations:migrate --no-interaction 2>/dev/null || true

if [ "$#" -gt 0 ]; then
    exec "$@"
fi

if [ -f package.json ]; then
    npm run build 2>/dev/null || true
fi

exec php -S 0.0.0.0:8000 -t public
