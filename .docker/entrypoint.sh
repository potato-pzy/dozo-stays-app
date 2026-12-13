#!/bin/sh

set -eu

mkdir -p \
    bootstrap/cache \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

should_optimize=false

# Hosts that assign the port at runtime (Render sets $PORT) configure
# SERVER_NAME=":{$PORT}". Caddy does not expand a placeholder inside another
# env value, so substitute it here or Caddy refuses to start.
case "${SERVER_NAME:-}" in
    *'{$PORT}'*)
        SERVER_NAME=$(printf '%s' "$SERVER_NAME" | sed "s/{\$PORT}/${PORT:-8080}/g")
        export SERVER_NAME
        ;;
esac

if [ "${1:-}" = "frankenphp" ]; then
    should_optimize=true

    # Hosts without a release phase (e.g. Render Docker) opt in via env.
    # One-time wipe: set OPENKOS_RESET_DB_TOKEN to a new value to drop all
    # data once. The token is remembered, so restarts do not wipe again.
    if [ -n "${OPENKOS_RESET_DB_TOKEN:-}" ]; then
        php artisan app:reset-database-once "$OPENKOS_RESET_DB_TOKEN" --ansi
    fi

    if [ "${OPENKOS_RUN_MIGRATIONS:-false}" = "true" ]; then
        php artisan migrate --force --ansi
    fi

    # First boot (no users yet): demo dataset if asked for, otherwise only
    # the base data (roles, settings, cities, owner login).
    if [ "${OPENKOS_RUN_MIGRATIONS:-false}" = "true" ] || [ "${OPENKOS_SEED_DEMO:-false}" = "true" ]; then
        users=$(php artisan tinker --execute='print(App\Models\User::query()->count());' 2>/dev/null | tr -cd '0-9')
        if [ "${users:-0}" -eq 0 ]; then
            if [ "${OPENKOS_SEED_DEMO:-false}" = "true" ]; then
                php artisan db:seed --force --ansi
            else
                php artisan db:seed --class='Database\Seeders\BaseSeeder' --force --ansi
            fi
        fi
    fi
fi

if [ "${1:-}" = "php" ] && [ "${2:-}" = "artisan" ]; then
    case "${3:-}" in
        queue:work|schedule:work)
            should_optimize=true
            ;;
    esac
fi

if [ "$should_optimize" = true ] && [ "${LARAVEL_OPTIMIZE:-true}" = true ]; then
    php artisan optimize --ansi
fi

exec "$@"
