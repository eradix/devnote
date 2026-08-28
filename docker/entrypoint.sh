#!/bin/sh
set -e

# APP_KEY, DB_* etc. are expected to come in as real environment variables
# (docker-compose env_file / environment, or `docker run -e`), not a baked-in
# .env file, so a container restart never rotates the key or config.
if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set. Generate one with 'php artisan key:generate --show' and put it in your .env." >&2
    exit 1
fi

# docker-compose's healthcheck already gates startup order, but this is a cheap
# safety net for anyone running the image outside compose (`docker run` against an
# external MySQL that's still coming up).
tries=0
until php artisan db:show --json >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 15 ]; then
        echo "Could not reach the database after ${tries} attempts." >&2
        exit 1
    fi
    sleep 2
done

php artisan migrate --force

exec "$@"
