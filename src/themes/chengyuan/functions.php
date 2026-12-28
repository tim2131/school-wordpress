<?php
/** 系所版外觀：只改顏色、頁首、頁尾和標題樣式，其他版型和 hechuan 共用 */
defined( 'ABSPATH' ) || exit;
require_once dirname( __DIR__ ) . '/hechuan/functions.php';

add_filter( 'hechuan_colors', fn() => [
	'navy' => [ '主色', '#0B5481' ],
	'deep' => [ '深色（選到的方塊、標題）', '#003366' ],
	'btn'  => [ '按鈕', '#6897FF' ],
	'sky'  => [ '輪播箭頭、圖卡框線', '#6897FF' ],
	'tag'  => [ '標籤與日期', '#E56E00' ],
] );

add_filter( 'hechuan_fields', fn( $f ) => array_diff_key( $f, [ 'hechuan_email' => 1 ] ) + [
	'hechuan_hours' => [ '服務時間', 'text' ],
	'hechuan_units' => [ '頁尾聯絡窗口（每行一個：圖示｜名稱｜承辦人｜電話｜信箱）', 'textarea' ],
] );

add_filter( 'hk_date_format', fn() => 'Y-m-d' );
add_filter( 'hk_text', fn( $t, $k ) => [ 'read' => hk_is_en() ? 'Read more' : '查看更多', 'view' => hk_is_en() ? 'Read more' : '查看更多' ][ $k ] ?? $t, 10, 2 );
add_filter( 'hechuan_icons', fn( $p ) => [ 'more' => $p['arrow'] ] + $p );
/** 內頁方塊頁籤上的書本圖示 */
add_filter( 'hechuan_snav_icon', fn() => '<i class="sn-i">' . hechuan_glyph( 'book' ) . '</i>' );

/** 內頁大標題第一個字用亮藍色 */
function chengyuan_title( string $t ): string {
	$first = mb_substr( $t, 0, 1 );
	return '<span class="ch1">' . esc_html( $first ) . '</span>' . esc_html( mb_substr( $t, 1 ) );
}

add_filter( 'hechuan_mark', fn() => '<svg class="mark" viewBox="0 0 48 48" aria-hidden="true"><circle class="m0" cx="24" cy="24" r="24"/><path class="m1" d="M24 39V21M24 29Q12 27 12 15M24 25Q36 24 36 14M24 21Q23 14 24 9"/></svg>' );
