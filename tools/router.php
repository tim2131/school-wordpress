<?php
// 本機測試用：子目錄多站台的網址規則
$root = realpath( __DIR__ . ( str_starts_with( $_SERVER['HTTP_HOST'] ?? '', 'acct.' ) ? '/../site-b' : '/../site' ) );
$uri  = urldecode( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
if ( preg_match( '#^/en/(wp-(?:content|admin|includes|login\.php|cron\.php|json).*)$#', $uri, $m ) && ! str_starts_with( $m[1], 'wp-json' ) ) {
	$uri = '/' . $m[1];
}
$file = $root . $uri;
if ( is_dir( $file ) && ! str_ends_with( $uri, '/' ) && file_exists( $file . '/index.php' ) ) {
	header( 'Location: ' . $_SERVER['REQUEST_URI'] . '/', true, 301 );
	return true;
}
if ( is_dir( $file ) && file_exists( rtrim( $file, '/' ) . '/index.php' ) ) {
	$file = rtrim( $file, '/' ) . '/index.php';
}
if ( is_file( $file ) && ! str_ends_with( $file, '.php' ) ) {
	$types = [ 'css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'gif' => 'image/gif', 'json' => 'application/json', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'pdf' => 'application/pdf', 'ics' => 'text/calendar', 'map' => 'application/json' ];
	header( 'Content-Type: ' . ( $types[ strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ] ?? 'application/octet-stream' ) );
	header( 'Cache-Control: max-age=60' );
	header( 'Content-Length: ' . filesize( $file ) );
	readfile( $file );
	return true;
}
if ( ! is_file( $file ) ) {
	$file = $root . '/index.php';
}
// 大量截圖時把整頁結果存起來（HK_PAGE_CACHE=資料夾）；登入中、POST、後台都不存
$cache = getenv( 'HK_PAGE_CACHE' );
if ( $cache && 'GET' === $_SERVER['REQUEST_METHOD'] && str_ends_with( $file, $root . '/index.php' ) && ! str_contains( $_SERVER['HTTP_COOKIE'] ?? '', 'logged_in' ) ) {
	$hit = $cache . '/' . md5( $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . ( $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '' ) );
	if ( is_file( $hit ) ) {
		[ $code, $type, $body ] = explode( "\n", file_get_contents( $hit ), 3 );
		http_response_code( (int) $code );
		header( 'Content-Type: ' . $type );
		echo $body;
		return true;
	}
	ob_start( function ( $b ) use ( $hit ) {
		$t = 'text/html; charset=UTF-8';
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'Location:' ) ) {
				return $b;
			}
			if ( 0 === stripos( $h, 'Content-Type:' ) ) {
				$t = trim( substr( $h, 13 ) );
			}
		}
		file_put_contents( $hit, http_response_code() . "\n" . $t . "\n" . $b );
		return $b;
	} );
}
$_SERVER['DOCUMENT_ROOT']   = $root;
$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['SCRIPT_NAME']     = str_replace( $root, '', $file );
$_SERVER['PHP_SELF']        = $_SERVER['SCRIPT_NAME'];
chdir( dirname( $file ) );
require $file;
