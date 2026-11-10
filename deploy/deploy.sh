#!/usr/bin/env bash
#
# BloodLink: release the latest code. Run as the deploy user (not root), on the server:
#
#     bash /var/www/bloodlink/deploy/deploy.sh
#     SKIP_BUILD=1 bash /var/www/bloodlink/deploy/deploy.sh   # assets built on your computer
#
# Puts the site in maintenance mode, pulls, installs, builds, migrates, rebuilds the caches,
# restarts the queue worker and brings the site back. If any step fails the site is brought
# back up anyway (with the old caches cleared) and the script exits with an error.
#
# Uploaded files in storage/app/private are not in git, so a pull never touches them.

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/bloodlink}"
BRANCH="${BRANCH:-main}"
PHP_VERSION="8.3"

cd "$APP_DIR"

if [[ $EUID -eq 0 ]]; then
    echo "Run this as the deploy user, not root (files would end up owned by root)." >&2
    exit 1
fi

step() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }

WENT_DOWN=0
on_exit() {
    local status=$?
    if [[ $status -ne 0 ]]; then
        printf '\n\033[1;31m!!  Deploy failed (exit %s). Bringing the site back up.\033[0m\n' "$status" >&2
        if [[ -f vendor/autoload.php ]]; then
            # Stale caches can point at code that changed; drop them rather than serve errors.
            php artisan optimize:clear || true
            [[ $WENT_DOWN == 1 ]] && php artisan up || true
        fi
        echo "Check the output above. If a migration failed half-way, look at the database before deploying again." >&2
    fi
    exit "$status"
}
trap on_exit EXIT

if [[ -f vendor/autoload.php ]] && [[ -n "$(grep -E '^APP_KEY=.+' .env || true)" ]]; then
    step "Maintenance mode on"
    # --retry tells browsers when to try again; --refresh reloads the maintenance page.
    php artisan down --retry=60 --refresh=15
    WENT_DOWN=1
fi

step "Pull ${BRANCH}"
git fetch --prune origin
# --ff-only: refuse rather than merge if someone edited files on the server.
git checkout "$BRANCH"
git pull --ff-only origin "$BRANCH"
git log -1 --oneline

step "PHP packages"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

if ! grep -qE '^APP_KEY=.+' .env; then
    step "No APP_KEY yet (first deploy): generating one"
    php artisan key:generate --force
fi

if [[ "${SKIP_BUILD:-0}" == 1 ]]; then
    # You built on your own computer and uploaded public/build (docs/DEPLOYMENT.md).
    step "Front-end build skipped (SKIP_BUILD=1)"
    [[ -f public/build/manifest.json ]] || { echo "public/build/manifest.json is missing; upload the build first." >&2; exit 1; }
else
    step "Front-end build"
    # All front-end packages are devDependencies, so do not set NODE_ENV=production here.
    npm ci --no-audit --no-fund
    npm run build
fi

step "Database migrations"
php artisan migrate --force

# storage:link is not needed: every upload is on the private `local` disk
# (storage/app/private) and served through authorized routes, never from public/storage.

step "Caches"
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

step "Queue worker"
# Workers finish their current job and exit; Supervisor starts them again on the new code.
php artisan queue:restart
# On the first deploy the worker gave up earlier (no vendor/ yet); start it.
sudo -n /usr/bin/supervisorctl start 'bloodlink-worker:*' >/dev/null 2>&1 || true

step "Reload PHP-FPM (fresh opcache)"
sudo -n /usr/bin/systemctl reload "php${PHP_VERSION}-fpm" || echo "Could not reload PHP-FPM (no sudo rule?); opcache will pick up changes within seconds."

if [[ $WENT_DOWN == 1 ]] || [[ -f storage/framework/down ]]; then
    step "Maintenance mode off"
    php artisan up
fi

step "Deployed $(git rev-parse --short HEAD)"
