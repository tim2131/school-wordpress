<?php
/** 共用函式：文章卡片、縮圖、日期、分頁、分類網址。所有列表都用同一份輸出，載入更多之後樣式才會一致。 */
defined( 'ABSPATH' ) || exit;

function hk_is_en(): bool {
	return str_starts_with( get_locale(), 'en' );
}

function hk_t( string $key ): string {
	static $t = [
		'all'     => [ '看全部', 'View all' ],
		'read'    => [ 'MORE', 'MORE' ],
		'view'    => [ 'VIEW', 'VIEW' ],
		'more'    => [ '載入更多', 'Load more' ],
		'end'     => [ '已經是全部了', 'That is everything' ],
		'prev'    => [ '上一頁', 'Previous' ],
		'next'    => [ '下一頁', 'Next' ],
		'page'    => [ '第 %d 頁', 'Page %d' ],
		'pages'   => [ '分頁', 'Pages' ],
		'due'     => [ '%s 截止', 'Closes %s' ],
		'closed'  => [ '已截止', 'Closed' ],
		'none'    => [ '這一類目前沒有文章', 'Nothing here yet' ],
		'cal'     => [ '行事曆', 'Calendar' ],
		'pmonth'  => [ '上個月', 'Previous month' ],
		'nmonth'  => [ '下個月', 'Next month' ],
		'noevent' => [ '這個月沒有活動', 'No events this month' ],
		'ics'     => [ '加入我的日曆', 'Add to my calendar' ],
		'photos'  => [ '%d 張', '%d photos' ],
		'slidep'  => [ '上一張', 'Previous slide' ],
		'sliden'  => [ '下一張', 'Next slide' ],
		'pause'   => [ '暫停輪播', 'Pause slides' ],
		'play'    => [ '繼續輪播', 'Play slides' ],
		'goto'    => [ '第 %d 張', 'Slide %d' ],
		'watch'   => [ '播放：%s', 'Play: %s' ],
		'close'   => [ '關閉', 'Close' ],
		'zoom'    => [ '放大', 'Zoom' ],
		'full'    => [ '全螢幕', 'Full screen' ],
		'every'   => [ '全部', 'All' ],
		'new'     => [ '新', 'New' ],
	];
	return apply_filters( 'hk_text', $t[ $key ][ hk_is_en() ? 1 : 0 ] ?? $key, $key );
}

function hk_svg( string $name ): string {
	return function_exists( 'hechuan_icon' ) ? hechuan_icon( $name ) : '';
}

/** 中文標題換行時，最後一行至少留三個字，不會只掉一個字下去 */
function hk_keep( string $text ): string {
	return preg_match( '/^(.{4,}?)(?<![0-9,.])((?:[0-9]+ ?|[\x{3400}-\x{9fff}] ?){2}[\x{3400}-\x{9fff}][，。？！」）]?)$/u', $text, $m )
		? esc_html( $m[1] ) . '<i class="nw">' . esc_html( $m[2] ) . '</i>'
		: esc_html( $text );
}

/** 後台輸入的內文：表格外面加一層，手機上可以左右滑，不會把字擠斷 */
function hk_rich( string $html ): string {
	return preg_replace( '/<table\b.*?<\/table>/s', '<div class="tbl" tabindex="0">$0</div>', wp_kses_post( $html ) );
}

/** 實心大圖示由佈景主題提供 */
function hk_glyph( string $name ): string {
	return function_exists( 'hechuan_glyph' ) ? hechuan_glyph( $name ) : '';
}
function hk_glyphs(): array {
	return defined( 'HECHUAN_GLYPHS' ) ? array_map( fn( $g ) => $g[0], HECHUAN_GLYPHS ) : [];
}

/** 文章的主要分類（相簿優先） */
function hk_main_cat( int $id ): ?WP_Term {
	$cats = get_the_category( $id );
	foreach ( $cats as $c ) {
		if ( 'album' === $c->slug ) {
			return $c;
		}
	}
	return $cats[0] ?? null;
}

/** 點標籤要去哪裡：後台「分類」裡選好的頁面；沒選就用分類彙整頁 */
function hk_cat_url( WP_Term $cat ): string {
	$page = (int) get_term_meta( $cat->term_id, 'hk_page', true );
	if ( $page && 'publish' === get_post_status( $page ) ) {
		$tab = get_term_meta( $cat->term_id, 'hk_tab', true );
		$url = get_permalink( $page );
		return $tab ? add_query_arg( 'tab', $cat->slug, $url ) : $url;
	}
	return get_category_link( $cat );
}

function hk_date( int $id, bool $full = false ): string {
	$ts = get_post_timestamp( $id );
	return hk_is_en() ? wp_date( $full ? 'j F Y' : 'j M Y', $ts ) : wp_date( apply_filters( 'hk_date_format', 'Y 年 n 月 j 日' ), $ts );
}

function hk_ymd( string $ymd ): string {
	$ts = strtotime( $ymd . ' 12:00:00' );
	return $ts ? ( hk_is_en() ? gmdate( 'j M Y', $ts ) : gmdate( apply_filters( 'hk_date_format', 'Y 年 n 月 j 日' ), $ts ) ) : '';
}

/** 截止日：一週內會變紅色，過了顯示已截止 */
function hk_due( int $id ): string {
	$d = (string) get_post_meta( $id, 'hk_deadline', true );
	if ( '' === $d ) {
		return '';
	}
	$left = (int) round( ( strtotime( $d ) - strtotime( wp_date( 'Y-m-d' ) ) ) / DAY_IN_SECONDS );
	if ( $left < 0 ) {
		return '<span class="due off">' . esc_html( hk_t( 'closed' ) ) . '</span>';
	}
	$text = sprintf( hk_t( 'due' ), gmdate( hk_is_en() ? 'j M' : 'n/j', strtotime( $d ) ) );
	return '<span class="due' . ( $left <= 7 ? ' soon' : '' ) . '" data-due="' . esc_attr( $d ) . '">' . esc_html( $text ) . '</span>';
}

/** 縮圖：沒有精選圖片就放校徽（中文站、英文站各自的校名） */
function hk_thumb( int $id, string $size = 'hk-card' ): string {
	if ( has_post_thumbnail( $id ) ) {
		return get_the_post_thumbnail( $id, $size, [ 'alt' => '' ] );
	}
	return '<span class="no-img">' . ( function_exists( 'hechuan_mark' ) ? hechuan_mark() : '' ) . '<span>' . esc_html( get_bloginfo( 'name' ) ) . '</span></span>';
}

function hk_badge( int $id ): string {
	$cat = hk_main_cat( $id );
	return $cat ? '<a class="badge" href="' . esc_url( hk_cat_url( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>' : '';
}

/** 卡片和列表共用同一組內容：圖、分類、標題、期限、更多、日期。排列順序由佈景主題的 CSS 決定 */
function hk_post_bits( int $id ): string {
	return '<div class="p-tag">' . hk_badge( $id ) . '</div><h3 class="p-h"><a class="cover" href="' . esc_url( get_permalink( $id ) ) . '">' . hk_keep( get_the_title( $id ) ) . '</a></h3><div class="p-due">' . hk_due( $id ) . '</div><span class="p-more" aria-hidden="true">' . esc_html( hk_t( 'read' ) ) . hk_svg( 'more' ) . '</span><div class="p-date">' . ( 'post' === get_post_type( $id ) ? '<time datetime="' . esc_attr( get_the_date( 'Y-m-d', $id ) ) . '">' . esc_html( hk_date( $id ) ) . '</time>' : '' ) . '</div>';
}

/** 直式卡片 */
function hk_card( int $id ): string {
	return '<article class="cd"><div class="cd-img">' . hk_thumb( $id ) . '</div>' . hk_post_bits( $id ) . '</article>';
}

/** 橫式一列 */
function hk_row( int $id ): string {
	return '<article class="rw">' . hk_post_bits( $id ) . '</article>';
}

/** 首頁的簡短公告：左邊大日期、右邊標題和截止日 */
function hk_brief( int $id ): string {
	$ts  = get_post_timestamp( $id );
	$due = hk_due( $id );
	return '<article class="rw bf"><time class="bf-d" datetime="' . esc_attr( wp_date( 'Y-m-d', $ts ) ) . '"><span class="sr">' . esc_html( hk_date( $id ) ) . '</span><b aria-hidden="true">' . esc_html( wp_date( 'd', $ts ) ) . '</b><i aria-hidden="true">' . esc_html( wp_date( hk_is_en() ? 'M Y' : 'Y.m', $ts ) ) . '</i></time><div class="bf-b"><h3 class="p-h"><a class="cover" href="' . esc_url( get_permalink( $id ) ) . '">' . hk_keep( get_the_title( $id ) ) . '</a></h3>' . $due . '</div>' . hk_svg( 'more' ) . '</article>';
}

/** 分頁列 */
function hk_pager( int $cur, int $max, callable $url ): string {
	if ( $max < 2 ) {
		return '';
	}
	$out  = '<nav class="pager" aria-label="' . esc_attr( hk_t( 'pages' ) ) . '">';
	$out .= $cur > 1 ? '<a class="pv" rel="prev" href="' . esc_url( $url( $cur - 1 ) ) . '">' . hk_svg( 'left' ) . '<span>' . esc_html( hk_t( 'prev' ) ) . '</span></a>' : '';
	for ( $i = 1; $i <= $max; $i++ ) {
		if ( 1 !== $i && $max !== $i && abs( $i - $cur ) > 1 ) {
			if ( 2 === $i || $max - 1 === $i ) {
				$out .= '<span class="gap">…</span>';
			}
			continue;
		}
		$out .= $i === $cur
			? '<span class="on" aria-current="page">' . $i . '</span>'
			: '<a href="' . esc_url( $url( $i ) ) . '" aria-label="' . esc_attr( sprintf( hk_t( 'page' ), $i ) ) . '">' . $i . '</a>';
	}
	$out .= $cur < $max ? '<a class="nx" rel="next" href="' . esc_url( $url( $cur + 1 ) ) . '"><span>' . esc_html( hk_t( 'next' ) ) . '</span>' . hk_svg( 'right' ) . '</a>' : '';
	return $out . '</nav>';
}

/** 目前頁面的網址（不含查詢字串） */
function hk_here(): string {
	return is_front_page() ? home_url( '/' ) : (string) get_permalink( get_queried_object_id() );
}

function hk_get( string $key ): string {
	return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}

/** 後台輸入的連結：站內路徑自動補上這一站的網址 */
function hk_link( $link ): string {
	$u = is_array( $link ) ? ( $link['url'] ?? '' ) : (string) $link;
	if ( '' === $u ) {
		return '';
	}
	return str_starts_with( $u, '/' ) && ! str_starts_with( $u, '//' ) ? home_url( $u ) : $u;
}
