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

    # Hosts without a release phase (e.g. Render Docker) can opt in via env:
    # migrate on every web boot, and seed the demo dataset only when the
    # users table is still empty (first boot).
    if [ "${OPENKOS_RUN_MIGRATIONS:-false}" = "true" ]; then
        php artisan migrate --force --ansi
    fi

    if [ "${OPENKOS_SEED_DEMO:-false}" = "true" ]; then
        demo_users=$(php artisan tinker --execute='print(App\Models\User::query()->count());' 2>/dev/null | tr -cd '0-9')
        if [ "${demo_users:-0}" -eq 0 ]; then
            php artisan db:seed --force --ansi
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
