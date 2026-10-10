#!/bin/sh
# Render boot script for the single-stage Dockerfile (php artisan serve).
# - Migrates on every boot (idempotent; replaces the pre-deploy command).
# - Seeds the demo dataset only when the users table is still empty.
set -eu

php artisan migrate --force --ansi

demo_users=$(php artisan tinker --execute='print(App\Models\User::query()->count());' 2>/dev/null | tr -cd '0-9')
if [ "${demo_users:-0}" -eq 0 ]; then
    php artisan db:seed --force --ansi
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
