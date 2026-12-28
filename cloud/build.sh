#!/bin/bash
# 建置一個網站的雲端版：SITE=a（高中）或 b（會計系）
# 產出：dist/（靜態頁＋樣式、程式、圖片，由 CDN 直接給）、wp/（給 PHP 用的 WordPress）、data/base.sqlite（裝好、匯好內容的資料庫）
set -euo pipefail
cd "$(dirname "$0")"; HERE=$PWD; REPO=$(cd .. && pwd)
SITE=${SITE:?請設定 SITE=a 或 b}
HK_HOST=${HK_HOST:-${VERCEL_PROJECT_PRODUCTION_URL:-localhost:3000}}; HK_SCHEME=${HK_SCHEME:-https}
WP_VERSION=${WP_VERSION:-latest}; ELEMENTOR_VERSION=${ELEMENTOR_VERSION:-4.0.0}; SQLITE_VERSION=${SQLITE_VERSION:-3.0.1}; OCEANWP_VERSION=${OCEANWP_VERSION:-4.2.9}
[ "$SITE" = b ] && { THEME=chengyuan; TITLE=澄遠大學會計學系; } || { THEME=hechuan; TITLE=禾川高級中學; }
TMP=${HK_CACHE:-$HERE/.cache}; mkdir -p "$TMP"
say() { echo "── [$SITE] $*"; }

# PHP：本機有就用本機的，沒有就用套件附的那一份（和正式環境同一個）
P=$HERE/node_modules/serverlesswp/php-files
if [ -z "${HK_PHP:-}" ]; then chmod +x "$P/php"; HK_PHP="$P/php -c $P/php.ini -d extension_dir=$P/exts"; export LD_LIBRARY_PATH="$P/lib:${LD_LIBRARY_PATH:-}"; fi
$HK_PHP -v >/dev/null 2>&1 || { say '補上 PHP 需要的系統函式庫'; (dnf install -y -q libxml2 bzip2-libs libcurl || sudo apt-get install -y -qq libxml2 libcurl4) >/dev/null 2>&1 || true; $HK_PHP -v | head -1; }
get() { [ -s "$TMP/$2" ] || { say "下載 $2"; curl -fsSL --retry 3 -o "$TMP/$2.part" "$1" && mv "$TMP/$2.part" "$TMP/$2"; }; }

say '放入 WordPress、Elementor、主題和外掛'
rm -rf wp data dist; mkdir -p data
if [ -n "${HK_CORE:-}" ]; then # 本機測試：直接用已經解開的 WordPress
  mkdir wp; tar -C "$HK_CORE" --exclude=./wp-content --exclude=./wp-config.php -cf - . | tar -C wp -xf -; mkdir -p wp/wp-content/{plugins,themes,mu-plugins,languages}
  cp -r "$HK_CORE/wp-content/plugins/elementor" wp/wp-content/plugins/; cp -r "$HK_CORE/wp-content/languages/." wp/wp-content/languages/; cp -r "$HK_SQLITE" wp/wp-content/plugins/sqlite-database-integration; cp -r "$HK_CORE/wp-content/themes/oceanwp" wp/wp-content/themes/
  cp "$HK_WPCLI" "$TMP/wp-cli" 2>/dev/null || true
else
  get "https://wordpress.org/$([ "$WP_VERSION" = latest ] && echo latest || echo wordpress-$WP_VERSION).tar.gz" core.tar.gz
  get "https://downloads.wordpress.org/plugin/elementor.$ELEMENTOR_VERSION.zip" elementor.zip
  get "https://downloads.wordpress.org/plugin/sqlite-database-integration.$SQLITE_VERSION.zip" sqlite.zip
  get "https://downloads.wordpress.org/theme/oceanwp.$OCEANWP_VERSION.zip" oceanwp.zip || get https://downloads.wordpress.org/theme/oceanwp.zip oceanwp.zip
  get "https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar" wp-cli.phar
  tar xzf "$TMP/core.tar.gz" && mv wordpress wp
  mkdir -p wp/wp-content/mu-plugins; rm -rf wp/wp-content/plugins/* wp/wp-content/themes/*
  for z in elementor sqlite; do (cd wp/wp-content/plugins && node "$HERE/unzip.js" "$TMP/$z.zip" .); done
  (cd wp/wp-content/themes && node "$HERE/unzip.js" "$TMP/oceanwp.zip" .)
fi
WPCLI=${HK_WPCLI:-$TMP/wp-cli.phar}
W() { $HK_PHP -d memory_limit=512M -d error_reporting=E_ERROR "$WPCLI" --allow-root --path="$HERE/wp" "$@"; }
cp -rL "$REPO/src/plugins/hechuan-kit" wp/wp-content/plugins/; cp -rL "$REPO/src/themes/hechuan" wp/wp-content/themes/; [ "$THEME" = hechuan ] || cp -rL "$REPO/src/themes/$THEME" wp/wp-content/themes/
cp php/wp-config.php wp/wp-config.php; cp php/hk-cloud.php wp/wp-content/mu-plugins/
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#/hk-use-relative#g" -e 's#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#g' wp/wp-content/plugins/sqlite-database-integration/db.copy > wp/wp-content/db.php
node -e '
const c=require("crypto"),k=["AUTH_KEY","SECURE_AUTH_KEY","LOGGED_IN_KEY","NONCE_KEY","AUTH_SALT","SECURE_AUTH_SALT","LOGGED_IN_SALT","NONCE_SALT"];
require("fs").writeFileSync("wp/hk-build.php","<?php\n// 建置時產生，不進 Git\n"+k.map(x=>`define( "${x}", "${c.randomBytes(32).toString("hex")}" );`).join("\n")+`\ndefine( "HK_HOST", "${process.argv[1]}" );\ndefine( "HK_SCHEME", "${process.argv[2]}" );\n`);
require("fs").writeFileSync("data/secret",c.randomBytes(32).toString("hex"))' "$HK_HOST" "$HK_SCHEME"

export HK_DB_DIR=$HERE/data HK_DB_FILE=base.sqlite HK_BUILDING=1
URL=$HK_SCHEME://$HK_HOST
say '安裝多站台'
HK_INSTALLING=1 W core multisite-install --skip-config --url="$URL" --base=/ --title="$TITLE" --admin_user=editor --admin_password="$(node -p 'require("crypto").randomBytes(24).toString("hex")')" --admin_email=editor@demo.example --skip-email
[ -f wp/wp-content/languages/zh_TW.l10n.php ] || W language core install zh_TW
[ -n "${HK_CORE:-}" ] || W language plugin install elementor zh_TW || say '（Elementor 沒有中文語言包，用英文介面）'
W site create --slug=en --title="$TITLE" --email=editor@demo.example
W theme enable hechuan --network; [ "$THEME" = hechuan ] || W theme enable "$THEME" --network
W plugin activate elementor hechuan-kit --network
for U in "$URL/" "$URL/en/"; do
  W theme activate "$THEME" --url="$U"; W rewrite structure '/news/%postname%/' --url="$U"
  W option update elementor_css_print_method internal --url="$U"
done
say '匯入示範內容'
W eval-file "$REPO/tools/seed.php" "$REPO/media/seed-$SITE/zh.json" "$REPO/media/$SITE" --url="$URL/" | tail -1
W eval-file "$REPO/tools/seed.php" "$REPO/media/seed-$SITE/en.json" "$REPO/media/$SITE" --url="$URL/en/" | tail -1
W eval 'global $wpdb; $wpdb->query("CREATE TABLE ".hk_cloud_table()." (path varchar(190) NOT NULL, data longtext NOT NULL, PRIMARY KEY (path)) ".$wpdb->get_charset_collate());'
W user meta update editor locale zh_TW
# 一進來就能操作：關掉歡迎畫面與新手導覽
W user meta update editor show_welcome_panel 0
W user meta update editor elementor_introduction '{"e-editor-one-notice-pointer":true,"black_friday_pointer_2025":true,"birthday_pointer_2025":true}' --format=json
W user meta update editor wp_persisted_preferences '{"core":{"isInspectorSidebarOpened":true},"core/edit-post":{"welcomeGuide":false,"welcomeGuideTemplate":false,"fullscreenMode":true},"core/edit-site":{"welcomeGuide":false},"_modified":"2026-12-01T00:00:00.000Z"}' --format=json
W eval 'foreach ([1,2] as $b) { switch_to_blog($b); delete_expired_transients(true); restore_current_blog(); }'
$HK_PHP -r '$d=new PDO("sqlite:data/base.sqlite");$d->exec("VACUUM");'

say '匯出一般瀏覽用的靜態頁'
$HK_PHP -d display_errors=0 -d opcache.enable_cli=1 -S 127.0.0.1:8123 -t "$HERE/wp" "$HERE/php/router.php" >/dev/null 2>&1 & SRV=$!; trap "kill $SRV 2>/dev/null || true" EXIT
for _ in $(seq 1 50); do curl -s -o /dev/null http://127.0.0.1:8123/ && break; sleep .3; done
EXPORT_FETCH=http://127.0.0.1:8123 node "$REPO/tools/export.js" "$URL" / dist; kill $SRV; trap - EXIT; unset HK_BUILDING
rm -rf dist/wp-content dist/wp-includes # 換成下面完整的一份

say '精簡：正式環境用不到的檔案'
find wp -name '*.map' -delete
node -e '
const fs=require("fs"),p=require("path");let n=0,s=0;
const go=(d)=>{const L=fs.readdirSync(d,{withFileTypes:true}),N=new Set(L.map(x=>x.name));for(const x of L){const f=p.join(d,x.name);if(x.isDirectory())go(f);else if(/\.(js|css)$/.test(x.name)&&!/\.min\./.test(x.name)&&N.has(x.name.replace(/\.(js|css)$/,".min.$1"))){s+=fs.statSync(f).size;n++;fs.unlinkSync(f)}}};
go("wp/wp-includes/js/dist");go("wp/wp-content/plugins/elementor/assets");console.log(`   少 ${n} 個檔案、${(s/1048576).toFixed(0)} MB`)'
rm -rf wp/wp-content/themes/oceanwp/{sass,assets,woocommerce,tribe-events,node_modules,languages} wp/wp-content/plugins/{akismet,hello.php} wp/readme.html wp/license.txt

say '樣式、程式、圖片交給 CDN；PHP 用不到的就不放進函式'
node -e '
const fs=require("fs"),p=require("path"),X=/\.(css|js|mjs|svg|png|gif|jpe?g|webp|woff2?|ttf|eot|ico|pdf|vtt|mp4|webm|json|htm|swf|wav|mp3)$/i;
// 只給瀏覽器用、PHP 不會讀的：從函式拿掉（函式越小，第一次啟動越快）
const only=/^wp-(admin|includes)\/js\/.*\.js$|^wp-content\/plugins\/elementor\/assets\/js\/.*\.js$|^wp-content\/plugins\/elementor\/assets\/lib\/.*\.(js|svg|woff2?|ttf|eot|png|gif|jpe?g)$|^wp-content\/uploads\/.*\.(mp4|pdf|vtt)$/i;
let a=0,b=0;const go=(d)=>{for(const x of fs.readdirSync("wp/"+d,{withFileTypes:true})){const r=p.posix.join(d,x.name);if(x.isDirectory()){go(r);continue}if(!X.test(x.name)||/block\.json$|theme\.json$|composer\.json$/.test(x.name))continue;const t="dist/"+r;fs.mkdirSync(p.dirname(t),{recursive:true});if(only.test(r)){fs.renameSync("wp/"+r,t);b++}else{fs.copyFileSync("wp/"+r,t);a++}}};go("");console.log(`   共用 ${a} 個、只給瀏覽器 ${b} 個`)'
du -sh dist wp data
