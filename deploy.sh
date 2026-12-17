#!/usr/bin/env bash
# Run on the server to update the live site from GitHub:  bash deploy.sh
# .env and uploaded files are not in git, so they are left as they are.
set -euo pipefail
cd "$(dirname "$0")"

git pull --ff-only
"$(command -v composer2 || command -v composer)" install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
echo "Done."
