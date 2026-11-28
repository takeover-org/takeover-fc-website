#!/usr/bin/env bash
# Deploys apps/api to Hostinger. Run from the repo root: scripts/deploy-api.sh
#
# Order matters: back up the database, upload code (never .env, uploads or the
# machine-specific bootstrap cache), install production dependencies, migrate,
# cache, then check the site answers. Stops at the first failure.
set -euo pipefail

HOST=hostinger-fc
APP='~/apps/takeover-fc-api'
URL=https://fc-api.takeovercreatives.com
cd "$(dirname "$0")/../apps/api"

echo "== tests"
php artisan test --compact >/dev/null || { echo "Tests failed; nothing deployed."; exit 1; }

echo "== build panel theme"
npm ci --silent && npm run build >/dev/null

echo "== backup"
ssh $HOST "cd $APP && mkdir -p ~/backups && umask 077 && f=\$(mktemp) && printf '[client]\nuser=%s\npassword=%s\n' \"\$(grep ^DB_USERNAME .env | cut -d= -f2)\" \"\$(grep ^DB_PASSWORD .env | cut -d= -f2- | tr -d '\"')\" > \$f && mysqldump --defaults-extra-file=\$f --single-transaction u978121777_takeoverfc | gzip > ~/backups/takeoverfc-\$(date +%Y%m%d-%H%M%S).sql.gz; rm -f \$f"

echo "== upload"
rsync -az --delete -e ssh \
  --exclude vendor --exclude node_modules --exclude .env --exclude 'database/*.sqlite' \
  --exclude 'bootstrap/cache/*.php' \
  --exclude 'storage/logs/*' --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*.php' \
  --exclude 'storage/framework/cache/data/*' --exclude 'storage/app/public/*' --exclude 'storage/app/private/*' \
  --exclude 'storage/app/livewire-tmp/*' --exclude public/storage --exclude .phpunit.cache --exclude .DS_Store \
  ./ $HOST:apps/takeover-fc-api/

echo "== install, migrate, cache"
ssh $HOST "cd $APP && P=/opt/alt/php84/usr/bin/php && \
  \$P -d memory_limit=-1 /usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction -q && \
  \$P artisan migrate --force && \
  \$P artisan optimize && \$P artisan filament:optimize >/dev/null"

echo "== check"
for path in /api/v1/health /api/v1/pages /admin/login; do
  code=$(curl -s -o /dev/null -w '%{http_code}' "$URL$path")
  echo "$path $code"
  [ "$code" = 200 ] || { echo "Site check failed. Latest backup is in ~/backups on the server."; exit 1; }
done
echo "== deployed"
