<?php
/**
 * Plugin Name: 雲端試用模式
 * Description: 每位訪客一份自己的資料：自動登入、不寄信、上傳的檔案存進自己的資料庫、兩小時後清除。
 */
defined( 'ABSPATH' ) || exit;

const HK_DEMO_LOGIN = 'editor';
define( 'HK_SANDBOX', $_SERVER['HTTP_X_HK_SANDBOX'] ?? '' ); // 只由 api/index.js 設定，外面送進來的會先被拿掉
define( 'HK_TMP', '/tmp/hk/up' . ( HK_SANDBOX ? '-' . HK_SANDBOX : '' ) );

// ── 登入：進到試用模式就是這位編輯，不用帳號密碼
if ( HK_SANDBOX && ! function_exists( 'wp_validate_auth_cookie' ) ) {
	function wp_validate_auth_cookie( $cookie = '', $scheme = '' ) {
		static $id;
		return $id ??= (int) ( get_user_by( 'login', HK_DEMO_LOGIN )->ID ?? 0 );
	}
}
add_filter( 'logout_redirect', fn() => home_url( '/demo/exit' ) );
add_action( 'login_init', function () {
	if ( HK_SANDBOX && 'logout' !== ( $_REQUEST['action'] ?? '' ) ) {
		wp_safe_redirect( empty( $_REQUEST['redirect_to'] ) ? admin_url() : wp_unslash( $_REQUEST['redirect_to'] ) );
		exit;
	}
} );
add_filter( 'admin_email_check_interval', '__return_false' );

// ── 不對外：不寄信、不檢查更新、不跑心跳
add_filter( 'pre_wp_mail', '__return_true' );
foreach ( [ 'update_core', 'update_plugins', 'update_themes' ] as $t ) {
	add_filter( "pre_site_transient_$t", fn() => (object) [ 'last_checked' => time(), 'updates' => [], 'response' => [], 'translations' => [], 'version_checked' => $GLOBALS['wp_version'] ?? '' ] );
}
add_filter( 'pre_site_transient_php_check_' . md5( PHP_VERSION ), fn() => [ 'is_acceptable' => true, 'is_secure' => true, 'recommended_version' => '8.3', 'is_supported' => true ] );
add_action( 'admin_init', function () {
	remove_action( 'admin_init', '_maybe_update_core' );
	remove_action( 'admin_init', '_maybe_update_plugins' );
	remove_action( 'admin_init', '_maybe_update_themes' );
}, 0 );
add_action( 'init', fn() => wp_deregister_script( 'heartbeat' ), 1 );
add_filter( 'site_status_tests', '__return_empty_array' );
add_action( 'do_meta_boxes', function ( $screen ) { // 控制台只留和網站內容有關的
	if ( 'dashboard' === $screen ) {
		foreach ( $GLOBALS['wp_meta_boxes']['dashboard'] ?? [] as $ctx => $pri ) {
			foreach ( $pri as $boxes ) {
				foreach ( array_keys( $boxes ) as $id ) {
					if ( ! in_array( $id, [ 'dashboard_right_now', 'dashboard_activity', 'dashboard_quick_press' ], true ) && ! str_starts_with( $id, 'hk' ) ) {
						remove_meta_box( $id, 'dashboard', $ctx );
					}
				}
			}
		}
	}
}, 99 );

// ── 上傳：主機的檔案唯讀，新檔先寫到暫存區，再收進試用者自己的資料庫
add_filter( 'upload_dir', function ( $u ) {
	if ( getenv( 'HK_BUILDING' ) ) {
		return $u;
	}
	foreach ( [ 'path', 'basedir' ] as $k ) {
		$u[ $k ] = str_replace( WP_CONTENT_DIR . '/uploads', HK_TMP, $u[ $k ] );
	}
	return $u;
} );
add_filter( 'get_attached_file', function ( $f ) {
	if ( $f && ! file_exists( $f ) && str_starts_with( $f, HK_TMP . '/' ) ) {
		$rel = substr( $f, strlen( HK_TMP ) + 1 );
		$own = WP_CONTENT_DIR . '/uploads/' . $rel;
		if ( file_exists( $own ) ) {
			return $own;
		}
		if ( $row = hk_cloud_file( $rel ) ) {
			wp_mkdir_p( dirname( $f ) );
			file_put_contents( $f, $row ); // 換到另一台主機時，從資料庫還原
		}
	}
	return $f;
} );
function hk_cloud_table(): string {
	global $wpdb;
	return $wpdb->base_prefix . 'hk_files';
}
function hk_cloud_file( string $rel ): ?string {
	global $wpdb;
	$v = $wpdb->get_var( $wpdb->prepare( 'SELECT data FROM ' . hk_cloud_table() . ' WHERE path = %s', $rel ) );
	return $v ? base64_decode( $v ) : null;
}
function hk_cloud_keep( string $file ): void {
	global $wpdb;
	if ( HK_SANDBOX && str_starts_with( $file, HK_TMP . '/' ) && is_file( $file ) && filesize( $file ) < 3 * MB_IN_BYTES ) {
		$wpdb->replace( hk_cloud_table(), [ 'path' => substr( $file, strlen( HK_TMP ) + 1 ), 'data' => base64_encode( file_get_contents( $file ) ) ] );
	}
}
add_filter( 'wp_generate_attachment_metadata', function ( $meta, $id ) {
	$main = get_attached_file( $id );
	hk_cloud_keep( $main );
	foreach ( $meta['sizes'] ?? [] as $s ) {
		hk_cloud_keep( dirname( $main ) . '/' . $s['file'] );
	}
	if ( ! empty( $meta['original_image'] ) ) {
		hk_cloud_keep( dirname( $main ) . '/' . $meta['original_image'] );
	}
	return $meta;
}, 99, 2 );
add_filter( 'wp_client_side_media_processing_enabled', '__return_false' ); // 縮圖由主機一次做完，不要每個尺寸各送一次
add_filter( 'upload_size_limit', fn() => 3 * MB_IN_BYTES );
add_action( 'muplugins_loaded', function () {
	$p = rawurldecode( (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) );
	if ( ! preg_match( '#^(?:/en)?/wp-content/uploads/(.+)$#', $p, $m ) ) {
		return;
	}
	$f = HK_TMP . '/' . $m[1];
	$d = is_file( $f ) ? file_get_contents( $f ) : hk_cloud_file( $m[1] );
	if ( null === $d ) {
		status_header( 404 );
		exit;
	}
	$t = wp_check_filetype( $m[1], wp_get_mime_types() )['type'] ?: ( str_ends_with( $m[1], '.css' ) ? 'text/css' : 'application/octet-stream' );
	header( "Content-Type: $t" );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cache-Control: private, max-age=3600' );
	if ( 'image/svg+xml' === $t || str_contains( $t, 'html' ) ) {
		header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'" );
	}
	echo $d; // phpcs:ignore
	exit;
} );

// ── 有沒有真的改到內容：快取、編輯鎖、使用紀錄這些不算 → api/index.js 看到記號才存檔
if ( HK_SANDBOX ) {
	add_filter( 'query', function ( $q ) {
		static $marked = false;
		if ( ! $marked && preg_match( '/^\s*(INSERT|UPDATE|DELETE|REPLACE|CREATE|ALTER|DROP)\b/i', $q ) && ! preg_match( '/_transient_|session_tokens|_edit_lock|_edit_last|user-settings|elementor_log|_elementor_(inline_svg|page_assets|css|controls_usage|element_cache)|elementor_(controls_usage|scheme|global_css|remote_info|assets)|wp_cron|\'(cron|rewrite_rules|auto_core|fresh_site|recently_activated|can_compress_scripts)\'|nav_menu_options|community-events|elementor_events|force_deactivated_plugins|_elementor_design_system_sync|_elementor_migrations_state|_elementor_installed_time|e_editor_counter|elementor_connect_site_key|elementor_atomic_cache_validity|media_library_mode/', $q ) && ! str_ends_with( strtok( $_SERVER['REQUEST_URI'], '?' ), '/users/me' ) ) {
			$marked = true;
			touch( '/tmp/hk/dirty-' . HK_SANDBOX );
			getenv( 'HK_DEBUG' ) && error_log( 'DIRTY ' . $_SERVER['REQUEST_METHOD'] . ' ' . strtok( $_SERVER['REQUEST_URI'], '?' ) . ' ' . ( $_REQUEST['action'] ?? '' ) . ' :: ' . substr( preg_replace( '/\s+/', ' ', $q ), 0, 160 ) . ' … ' . substr( $q, -80 ) );
		}
		return $q;
	} );
}

// ── 提示：這是自己的一份，改壞了沒關係
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! HK_SANDBOX ) {
		return;
	}
	$bar->add_node( [ 'id' => 'hk-demo', 'title' => '試用模式：改了只有你看得到，2 小時後清除', 'parent' => 'top-secondary', 'href' => false ] );
	$bar->add_node( [ 'id' => 'hk-demo-exit', 'title' => '離開試用', 'parent' => 'top-secondary', 'href' => network_home_url( '/demo/exit' ) ] );
}, 5 );
add_action( 'admin_bar_menu', fn( $bar ) => $bar->remove_node( 'sqlite-db-integration' ), 9999 );
$css = fn() => print '<style>#wpadminbar #wp-admin-bar-hk-demo>.ab-item{background:#ff6a15;color:#111!important;font-weight:600}@media(max-width:1100px){#wpadminbar #wp-admin-bar-hk-demo{display:none}}</style>';
add_action( 'admin_head', $css );
add_action( 'wp_head', fn() => is_admin_bar_showing() && $css() );
add_action( 'wp_robots', fn( $r ) => [ 'noindex' => true, 'nofollow' => true ] );
