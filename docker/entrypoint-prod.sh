#!/bin/bash
set -e

echo "[entrypoint] Running migrations..."
php bin/console doctrine:migrations:migrate --no-interaction --env=prod

echo "[entrypoint] Warming up cache..."
php bin/console cache:warmup --env=prod

echo "[entrypoint] Starting supervisord..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
