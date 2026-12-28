#!/bin/bash
# 第一次啟動：安裝 WordPress 多站台（中文站在 /、英文站在 /en/）、中文語言包、Elementor，再匯入示範內容。
# 之後啟動：看到已經安裝好就直接開網站，你在後台改的內容都會留著。
# 環境變數：SITE=a|b、PORT、SITE_TITLE、DB_HOST、DB_NAME、DB_USER、DB_PASSWORD、WP_ADMIN_USER、WP_ADMIN_PASSWORD、ELEMENTOR_VERSION
set -euo pipefail
ROOT=${WP_ROOT:-/var/www/html}; REPO=${REPO:-/repo}; HOST="localhost:${PORT}"
W() { wp --allow-root --path="$ROOT" "$@"; }
cd "$ROOT"
say() { echo "── [$SITE] $*"; }

if [ ! -f wp-load.php ]; then say '放入 WordPress'; cp -r /usr/src/wordpress/. .; fi
if [ ! -f wp-config.php ]; then
  say '產生設定檔'
  W config create --dbhost="$DB_HOST" --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASSWORD" --dbcharset=utf8mb4 --skip-check --extra-php <<'PHP'
define( 'WP_MEMORY_LIMIT', '512M' );
define( 'FS_METHOD', 'direct' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', true );
PHP
fi

say '等資料庫'
for _ in $(seq 1 60); do php -r 'mysqli_report(0);[$h,$p]=explode(":",$argv[1].":3306");exit(@mysqli_connect($h,$argv[2],$argv[3],$argv[4],(int)$p)?0:1);' "$DB_HOST" "$DB_USER" "$DB_PASSWORD" "$DB_NAME" && break; sleep 2; done

if ! W core is-installed --network 2>/dev/null; then
  say '安裝多站台'
  W core multisite-install --url="http://$HOST" --base=/ --title="$SITE_TITLE" --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email=editor@demo.example --skip-email
fi

# 子目錄多站台的網址規則
cat > .htaccess <<'H'
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteRule ^([_0-9a-zA-Z-]+/)?wp-admin$ $1wp-admin/ [R=301,L]
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]
RewriteRule ^([_0-9a-zA-Z-]+/)?(wp-(content|admin|includes).*) $2 [L]
RewriteRule ^([_0-9a-zA-Z-]+/)?(.*\.php)$ $2 [L]
RewriteRule . index.php [L]
H

if [ ! -f wp-content/.demo-ready ]; then
  say '中文語言包與 Elementor'
  [ -f wp-content/languages/zh_TW.l10n.php ] || W language core install zh_TW
  [ -d wp-content/plugins/elementor ] || W plugin install elementor --version="$ELEMENTOR_VERSION"
  W language plugin install elementor zh_TW 2>/dev/null || say '（Elementor 沒有中文語言包，先用英文介面）'
  W site list --field=url | grep -q '/en/' || W site create --slug=en --title="$SITE_TITLE" --email=editor@demo.example
  THEME=hechuan; [ "$SITE" = b ] && THEME=chengyuan
  [ -d wp-content/themes/oceanwp ] || W theme install oceanwp --version="${OCEANWP_VERSION:-4.2.9}" || W theme install oceanwp
  W theme enable hechuan --network; [ "$THEME" = hechuan ] || W theme enable "$THEME" --network
  W plugin activate elementor hechuan-kit --network
  for U in "http://$HOST/" "http://$HOST/en/"; do
    W theme activate "$THEME" --url="$U"
    W rewrite structure '/news/%postname%/' --url="$U"
  done
  say '匯入示範內容（中文）'; W eval-file "$REPO/tools/seed.php" "$REPO/media/seed-$SITE/zh.json" "$REPO/media/$SITE" --url="http://$HOST/"
  say '匯入示範內容（英文）'; W eval-file "$REPO/tools/seed.php" "$REPO/media/seed-$SITE/en.json" "$REPO/media/$SITE" --url="http://$HOST/en/"
  touch wp-content/.demo-ready
fi

[ -n "${SETUP_ONLY:-}" ] && exit 0
chown -R www-data:www-data wp-content/uploads wp-content/languages wp-content/upgrade 2>/dev/null || true
chown www-data:www-data wp-content wp-content/plugins 2>/dev/null || true
# Apache 聽和外面一樣的埠號，WordPress 從容器裡連自己才連得到
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
say "好了：http://$HOST/　後台 http://$HOST/wp-admin/　帳號 $WP_ADMIN_USER"
exec apache2-foreground
