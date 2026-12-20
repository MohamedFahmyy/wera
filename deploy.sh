#!/usr/bin/env bash
set -euo pipefail

BRANCH="${1:-main}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

echo "==> Deploying WERA (weraplus.com) from branch: $BRANCH"

# Always exit maintenance mode even if a step fails
cleanup() {
    php artisan up >/dev/null 2>&1 || true
}
trap cleanup EXIT

# 1. Enter maintenance mode
echo "==> Entering maintenance mode..."
php artisan down --retry=60 || true

# 2. Pull latest code
echo "==> Pulling latest changes from origin/$BRANCH..."
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"

# 3. Install PHP dependencies (production)
if command -v composer >/dev/null 2>&1; then
    echo "==> Installing Composer dependencies..."
    composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
else
    echo "==> Composer not found in PATH; skipping composer install."
fi

# 4. Ensure writable directories & storage link
echo "==> Ensuring storage & cache directories..."
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache || true
php artisan storage:link || true

# 5. Run database migrations
echo "==> Running database migrations..."
php artisan migrate --force

# 6. Build frontend assets (if Node/npm is available)
if command -v npm >/dev/null 2>&1; then
    echo "==> Building frontend assets..."
    if [ -f package-lock.json ]; then
        npm ci --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
    npm run build
else
    echo "==> npm not found in PATH; skipping frontend build."
fi

# 7. Clear & rebuild Laravel caches
echo "==> Refreshing Laravel caches..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 8. Restart queue workers (if running)
php artisan queue:restart >/dev/null 2>&1 || true

# 9. Exit maintenance mode
echo "==> Bringing application back online..."
php artisan up

echo "==> Deployment complete! (weraplus.com)"
