#!/usr/bin/env bash
# Builds two upload-ready zips for cPanel shared hosting:
#   build/avabodh-app.zip    -> upload to /home/<cpanel-user>/avabodh/   (outside the web root)
#   build/avabodh-public.zip -> upload to /home/<cpanel-user>/public_html/
# Run from the project root on your Mac:  bash scripts/make-deploy-zip.sh
# Needs: rsync, zip, composer (PHP 8.3+). Your local vendor/ and .env are NOT touched.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAGE="$(mktemp -d)/avabodh"
OUT="$ROOT/build"
mkdir -p "$STAGE" "$OUT"

echo "==> Copying project to a clean staging folder"
rsync -a \
  --exclude '.git' --exclude '.env' --exclude '.env.*' --exclude 'node_modules' \
  --exclude '_to_delete' --exclude 'Claude outputs' --exclude 'build' \
  --exclude 'tests' --exclude '.DS_Store' --exclude 'vendor' \
  --exclude 'storage/logs/*' --exclude 'storage/framework/cache/data/*' \
  --exclude 'storage/framework/sessions/*' --exclude 'storage/framework/views/*' \
  --exclude 'bootstrap/cache/*.php' --exclude 'database/*.sqlite' \
  --exclude 'public/storage' --exclude 'public/hot' \
  --exclude 'server.js' --exclude 'package*.json' --exclude 'vite.config.js' \
  "$ROOT/" "$STAGE/"

# Legacy template demo pages (public/*.html) are not part of the Laravel site.
rm -f "$STAGE"/public/*.html

mkdir -p "$STAGE"/storage/{logs,framework/cache/data,framework/sessions,framework/views,app/public} "$STAGE"/bootstrap/cache

echo "==> Installing production-only PHP dependencies"
( cd "$STAGE" && composer install --no-dev --optimize-autoloader --no-interaction )

echo "==> Splitting public/ from the app"
PUB="$(mktemp -d)/public_html"
mv "$STAGE/public" "$PUB"

# index.php: the app lives one level up in ../avabodh instead of ../
sed -i.bak "s#__DIR__\.'/\.\./#__DIR__.'/../avabodh/#g" "$PUB/index.php" && rm "$PUB/index.php.bak"

# Force https + www on the live site only (kept out of the repo so local dev still works).
cat > "$PUB/.htaccess.new" <<'HT'
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off [OR]
    RewriteCond %{HTTP_HOST} !^www\. [NC]
    RewriteRule ^ https://www.avabodhfoundation.org%{REQUEST_URI} [L,R=301]
</IfModule>

HT
cat "$PUB/.htaccess" >> "$PUB/.htaccess.new" && mv "$PUB/.htaccess.new" "$PUB/.htaccess"

echo "==> Zipping"
rm -f "$OUT"/avabodh-app.zip "$OUT"/avabodh-public.zip
( cd "$STAGE" && zip -qr "$OUT/avabodh-app.zip" . -x '*.DS_Store' )
( cd "$PUB"   && zip -qr "$OUT/avabodh-public.zip" . -x '*.DS_Store' )

echo
ls -lh "$OUT"/avabodh-*.zip
echo "Done. Follow DEPLOYMENT.md from step 4."
