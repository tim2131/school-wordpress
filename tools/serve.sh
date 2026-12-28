#!/bin/bash
# 本機開發伺服器（不用 Docker 時）：tools/serve.sh [cache]
cd "$(dirname "$0")/.."; pkill -f "127.0.0.1:80 -t site" ; sleep 1
if [ "$1" = cache ]; then export HK_PAGE_CACHE=/tmp/hk-cache-$(date +%s); mkdir -p "$HK_PAGE_CACHE"; fi
PHP_CLI_SERVER_WORKERS=6 setsid nohup php -d memory_limit=512M -d opcache.enable_cli=1 -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:80 -t site tools/router.php >/tmp/hk-php.log 2>&1 &
