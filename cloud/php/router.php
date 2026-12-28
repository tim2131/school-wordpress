<?php
/** PHP 內建伺服器的網址規則：子目錄多站台（/en/wp-admin/…）、試用者自己上傳的檔案 */
$root = rtrim( $_SERVER['DOCUMENT_ROOT'], '/' );
$uri  = rawurldecode( (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) );
if ( str_contains( $uri, '..' ) || str_contains( $uri, "\0" ) ) {
	http_response_code( 400 );
	return true;
}
$uri = preg_replace( '#^/en/(wp-(?:content|admin|includes|login\.php|cron\.php|activate\.php|signup\.php|comments-post\.php))#', '/$1', $uri );
$file = $root . $uri;
if ( is_dir( $file ) && ! str_ends_with( $uri, '/' ) ) {
	$q = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_QUERY );
	header( 'Location: ' . parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) . '/' . ( $q ? "?$q" : '' ), true, 301 );
	return true;
}
if ( is_dir( $file ) ) {
	$file = rtrim( $file, '/' ) . '/index.php';
}
if ( is_file( $file ) && ! str_ends_with( $file, '.php' ) ) {
	$types = [ 'css' => 'text/css', 'js' => 'text/javascript', 'mjs' => 'text/javascript', 'svg' => 'image/svg+xml', 'webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'gif' => 'image/gif', 'json' => 'application/json', 'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'pdf' => 'application/pdf', 'vtt' => 'text/vtt', 'ico' => 'image/x-icon' ];
	header( 'Content-Type: ' . ( $types[ strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ] ?? 'application/octet-stream' ) );
	header( 'Cache-Control: public, max-age=86400' );
	readfile( $file );
	return true;
}
$own = str_ends_with( $file, '.php' ) && is_file( $file ) && ! str_starts_with( $uri, '/wp-content/uploads/' );
if ( ! $own ) {
	$file = $root . '/index.php';
}
$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['SCRIPT_NAME']     = substr( $file, strlen( $root ) );
$_SERVER['PHP_SELF']        = $_SERVER['SCRIPT_NAME'];
chdir( dirname( $file ) );
require $file;
