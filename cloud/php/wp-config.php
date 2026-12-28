<?php
/** 雲端試用版設定：資料庫是一個 SQLite 檔，由 api/index.js 決定這次要用哪一份 */
require __DIR__ . '/hk-build.php'; // 建置時產生：網域、金鑰

define( 'DB_DIR', getenv( 'HK_DB_DIR' ) ?: '/tmp/hk' );
define( 'DB_FILE', basename( $_SERVER['HTTP_X_HK_DB'] ?? ( getenv( 'HK_DB_FILE' ) ?: 'base.sqlite' ) ) );
define( 'DB_NAME', 'wp' );
define( 'DB_USER', '' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', '' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'SQLITE_JOURNAL_MODE', 'DELETE' ); // 整份資料只有一個檔案，才能整包存起來
define( 'SQLITE_MAIN_FILE', __DIR__ . '/wp-content/plugins/sqlite-database-integration/load.php' ); // 資料庫驅動已經由 db.php 載入，不用再啟用外掛
$table_prefix = 'wp_';

define( 'WP_MEMORY_LIMIT', '512M' );
define( 'WP_DEBUG', false );
define( 'FS_METHOD', 'direct' );
define( 'DISABLE_WP_CRON', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_HTTP_BLOCK_EXTERNAL', ! getenv( 'HK_BUILDING' ) ); // 上線後不連外；建置時要下載中文語言包
define( 'DISALLOW_FILE_EDIT', true );
define( 'DISALLOW_FILE_MODS', ! defined( 'WP_CLI' ) );
define( 'CONCATENATE_SCRIPTS', false ); // 後台的程式和樣式各自從 CDN 拿，不經過 PHP
define( 'WP_POST_REVISIONS', 5 );
define( 'EMPTY_TRASH_DAYS', 7 );

define( 'WP_ALLOW_MULTISITE', true );
if ( ! getenv( 'HK_INSTALLING' ) ) {
	define( 'MULTISITE', true );
	define( 'SUBDOMAIN_INSTALL', false );
	define( 'DOMAIN_CURRENT_SITE', HK_HOST );
	define( 'PATH_CURRENT_SITE', '/' );
	define( 'SITE_ID_CURRENT_SITE', 1 );
	define( 'BLOG_ID_CURRENT_SITE', 1 );
}

$_SERVER['HTTP_HOST'] = HK_HOST;
if ( 'https' === HK_SCHEME ) {
	$_SERVER['HTTPS'] = 'on';
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require_once ABSPATH . 'wp-settings.php';
