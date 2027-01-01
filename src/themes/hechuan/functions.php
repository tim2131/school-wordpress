<?php
/** 佈景主題設定：版面、選單、配色、語言切換。內容元件都在 hechuan-kit 外掛。 */
defined( 'ABSPATH' ) || exit;

/** 兩個學校主題都是 OceanWP 的子主題；共用的版型放在 hechuan，會計系只放不一樣的檔案 */
define( 'HECHUAN_DIR', __DIR__ );
define( 'HECHUAN_URI', get_theme_root_uri() . '/' . basename( __DIR__ ) );
require __DIR__ . '/inc/oceanwp.php';

/** 自己的主題有這個檔就用自己的，沒有就用共用的 */
function hechuan_file( string $rel ): string {
	$own = get_stylesheet_directory() . '/' . $rel;
	return is_file( $own ) ? $own : HECHUAN_DIR . '/' . $rel;
}
function hechuan_uri( string $rel ): string {
	return ( is_file( get_stylesheet_directory() . '/' . $rel ) ? get_stylesheet_directory_uri() : HECHUAN_URI ) . '/' . $rel;
}
function hechuan_part( string $name, array $args = [] ): void {
	load_template( hechuan_file( "parts/$name.php" ), false, $args );
}

/** 可以在「外觀 → 自訂 → 學校網站設定」換掉的顏色，其他顏色都從這裡推算 */
const HECHUAN_COLORS = [
	'navy'   => [ '主色', '#082C57' ],
	'accent' => [ '強調色', '#FF6A15' ],
	'red'    => [ '頁籤與按鈕', '#E7302C' ],
];

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'gallery', 'caption', 'style', 'script' ] );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo' );
	add_image_size( 'hk-card', 720, 468, true );
	register_nav_menus( [ 'main' => '主選單', 'links' => '相關連結（每一頁底部）', 'footer' => '頁尾連結' ] );
} );

/** 檔案版本：用內容算出來的，內容有改網址就會換，訪客不會看到舊的樣式 */
function hechuan_ver( string $file ): string {
	return substr( md5_file( $file ), 0, 8 );
}

add_action( 'wp_enqueue_scripts', function () {
	// 放在 Elementor 後面載入，圖片比例才不會被它的 .elementor img 蓋掉
	$after = wp_style_is( 'elementor-frontend', 'registered' ) ? [ 'elementor-frontend' ] : [];
	// 字型：fonts-more 排在最前面（同一個字以後面的檔案為準），而且不擋畫面
	foreach ( [ 'more' => 'assets/fonts-more.css', 'latin' => 'assets/fonts.css', 'site' => 'assets/fonts-site.css' ] as $k => $f ) {
		wp_enqueue_style( "hechuan-fonts-$k", hechuan_uri( $f ), [], hechuan_ver( hechuan_file( $f ) ) );
	}
	wp_enqueue_style( 'hechuan-base', HECHUAN_URI . '/assets/base.css', $after, hechuan_ver( HECHUAN_DIR . '/assets/base.css' ) );
	// 外觀各自一份 skin.css，元件結構共用 base.css
	wp_enqueue_style( 'hechuan', hechuan_uri( 'assets/skin.css' ), [ 'hechuan-base' ], hechuan_ver( hechuan_file( 'assets/skin.css' ) ) );
	wp_add_inline_style( 'hechuan', hechuan_color_css() );
	wp_enqueue_script( 'hechuan', HECHUAN_URI . '/assets/main.js', [], hechuan_ver( HECHUAN_DIR . '/assets/main.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] );
	wp_enqueue_script( 'hechuan-room', HECHUAN_URI . '/assets/make-room.js', [ 'hechuan' ], hechuan_ver( HECHUAN_DIR . '/assets/make-room.js' ), [ 'strategy' => 'defer', 'in_footer' => true ] ); // 回到頂端不壓到內容
}, 20 );

add_filter( 'style_loader_tag', fn( $tag, $handle ) => 'hechuan-fonts-more' === $handle ? str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $tag ) : $tag, 10, 2 );

// 最先用到的字型提早下載，文字不會先用別的字型閃一下
add_action( 'wp_head', function () {
	$en = str_starts_with( get_locale(), 'en' );
	foreach ( $en ? [ HECHUAN_URI . '/assets/fonts/roboto-latin-wght-normal.woff2' ] : [ hechuan_uri( 'assets/fonts/tc-1.woff2' ) . '?v=' . hechuan_ver( hechuan_file( 'assets/fonts/tc-1.woff2' ) ), HECHUAN_URI . '/assets/fonts/roboto-latin-wght-normal.woff2' ] as $u ) {
		echo '<link rel="preload" href="' . esc_url( $u ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
}, 2 );

/** 頁尾地圖：Elementor 的 Google 地圖元件。在後台「範本 → 頁尾地圖」改地點、縮放和高度，每一頁一起換 */
function hechuan_foot_map(): void {
	$id = (int) get_theme_mod( 'hechuan_foot_map', 0 );
	if ( ! $id || 'publish' !== get_post_status( $id ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return;
	}
	$front = \Elementor\Plugin::$instance->frontend;
	$css   = wp_styles()->queue;
	$js    = wp_scripts()->queue;
	echo '<div class="gmap">' . $front->get_builder_content_for_display( $id, true ) . '</div>'; // phpcs:ignore
	// 樣式已經跟著內容印出來（外框寫在 base.css），不用再多抓檔案
	wp_styles()->queue  = $css;
	wp_scripts()->queue = $js;
	// 文章、搜尋、404 不是用 Elementor 排的：不載入它的程式
	if ( ! is_singular() || ! get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true ) ) {
		remove_action( 'wp_footer', [ $front, 'wp_footer' ] );
	}
}

function hechuan_colors(): array {
	return apply_filters( 'hechuan_colors', HECHUAN_COLORS );
}

function hechuan_color_css(): string {
	$css = '';
	foreach ( hechuan_colors() as $name => [ , $hex ] ) {
		$css .= "--c-$name:" . ( sanitize_hex_color( get_theme_mod( "hechuan_c_$name", $hex ) ) ?: $hex ) . ';';
	}
	return ":root{{$css}}";
}

/** 外觀 → 自訂：配色、頁尾聯絡資訊 */
add_action( 'customize_register', function ( WP_Customize_Manager $wp ) {
	$wp->add_section( 'hechuan', [ 'title' => '學校網站設定', 'priority' => 20 ] );
	foreach ( hechuan_colors() as $name => [ $label, $hex ] ) {
		$wp->add_setting( "hechuan_c_$name", [ 'default' => $hex, 'sanitize_callback' => 'sanitize_hex_color' ] );
		$wp->add_control( new WP_Customize_Color_Control( $wp, "hechuan_c_$name", [ 'section' => 'hechuan', 'label' => $label ] ) );
	}
	$fields = apply_filters( 'hechuan_fields', [
		'hechuan_name_sub' => [ '校名下方小字', 'text' ],
		'hechuan_phone'    => [ '電話', 'text' ],
		'hechuan_fax'      => [ '傳真', 'text' ],
		'hechuan_email'    => [ '電子信箱', 'text' ],
		'hechuan_address'  => [ '地址', 'text' ],
		'hechuan_note'     => [ '頁尾說明', 'text' ],
	] );
	foreach ( $fields as $id => [ $label, $type ] ) {
		$wp->add_setting( $id, [ 'default' => '', 'sanitize_callback' => 'textarea' === $type ? 'sanitize_textarea_field' : 'sanitize_text_field' ] );
		$wp->add_control( $id, [ 'section' => 'hechuan', 'label' => $label, 'type' => $type ] );
	}
} );

function hechuan_is_en(): bool {
	return str_starts_with( get_locale(), 'en' );
}

/** 主題自己的字串：中文站、英文站各一份 */
function hechuan_t( string $key ): string {
	static $t = [
		'skip'    => [ '跳到主要內容', 'Skip to main content' ],
		'menu'    => [ '選單', 'Menu' ],
		'close'   => [ '關閉', 'Close' ],
		'search'  => [ '搜尋', 'Search' ],
		'ph'      => [ '找公告、入學、老師或表單', 'News, admissions, staff, forms' ],
		'home'    => [ '首頁', 'Home' ],
		'top'     => [ '回到最上面', 'Back to top' ],
		'prev'    => [ '上一則', 'Previous' ],
		'next'    => [ '下一則', 'Next' ],
		'back'    => [ '回到列表', 'Back to the list' ],
		'files'   => [ '附件', 'Attachments' ],
		'result'  => [ '「%s」的搜尋結果', 'Results for “%s”' ],
		'count'   => [ '共 %d 筆', '%d found' ],
		'none'    => [ '找不到符合的內容', 'Nothing matches that search' ],
		'nonetip' => [ '換個短一點的關鍵字，或從下面的分類開始找。', 'Try a shorter word, or start from one of these pages.' ],
		'404'     => [ '這一頁不在了', 'That page has moved' ],
		'404tip'  => [ '網址可能打錯，或文章已經下架。用搜尋找找看，或回到首頁。', 'The address may be wrong, or the post was taken down. Try a search, or go back home.' ],
		'gohome'  => [ '回首頁', 'Go home' ],
		'lang'    => [ 'English', '中文' ],
		'langlab' => [ '切換到英文版', 'Switch to Chinese' ],
		'due'     => [ '截止日', 'Deadline' ],
		'photos'  => [ '%d 張照片', '%d photos' ],
		'contact' => [ '聯絡我們', 'Contact us' ],
		'ext'     => [ '分機', 'Ext.' ],
		'links'   => [ '相關連結', 'More about us' ],
		'linksen' => [ 'More about us', 'Quick links' ],
		'follow'  => [ '其他管道', 'Other ways to reach us' ],
		'sub'     => [ '展開 %s 的子選單', 'Show pages under %s' ],
	];
	return $t[ $key ][ hechuan_is_en() ? 1 : 0 ] ?? $key;
}

function hechuan_mark(): string {
	return apply_filters( 'hechuan_mark', '<svg class="mark" viewBox="0 0 48 48" aria-hidden="true"><path class="m1" d="M33 8.5Q25 12 15 12.5M24 12V41M9 22H39"/><path class="m2" d="M24 22 11 36M24 22 37 36"/></svg>' );
}

function hechuan_icon( string $name ): string {
	$p = [
		'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'more'   => '<path d="M5 5l7 7-7 7M12 5l7 7-7 7"/>',
		'go'     => '<circle cx="12" cy="12" r="11" fill="currentColor" stroke="none"/><path d="M10 7l5 5-5 5" stroke="#fff"/>',
		'mail'   => '<path d="M3 6h18v13H3zM3 7l9 7 9-7"/>',
		'fax'    => '<path d="M7 9V3h10v6M4 9h16v9H4zM8 14h8v7H8z"/>',
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 4-7 8-7s8 2 8 7"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/>',
		'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'  => '<path d="M5 5l14 14M19 5 5 19"/>',
		'down'   => '<path d="M6 9l6 6 6-6"/>',
		'up'     => '<path d="M5 15l7-7 7 7"/>',
		'left'   => '<path d="M15 5l-7 7 7 7"/>',
		'right'  => '<path d="M9 5l7 7-7 7"/>',
		'date'   => '<path d="M5 6h14v14H5zM5 10h14M9 3v4M15 3v4"/>',
		'file'   => '<path d="M7 3h7l4 4v14H7zM14 3v4h4"/>',
		'phone'  => '<path d="M6 4h4l2 5-2.5 1.5a11 11 0 0 0 4 4L15 12l5 2v4a2 2 0 0 1-2 2A14 14 0 0 1 4 6a2 2 0 0 1 2-2z"/>',
		'pin'    => '<path d="M12 21s7-6.5 7-11.5a7 7 0 0 0-14 0C5 14.500 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
		'clock'  => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5l3.500 2"/>',
	];
	$p = apply_filters( 'hechuan_icons', $p );
	return '<svg class="ic ic-' . $name . '" viewBox="0 0 24 24" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
}

/** 實心大圖示：快速入口、頁尾按鈕 */
const HECHUAN_GLYPHS = [
	'school'   => [ '校舍', '<path d="M24 5 10 16v5H3v22h16V33a5 5 0 0 1 10 0v10h16V21h-7v-5z"/><circle cx="24" cy="19" r="5.500" fill="var(--gl,#fff)"/><path d="M24 15.500V19h3" stroke="currentColor" stroke-width="1.800" fill="none"/>' ],
	'chat'     => [ '對話', '<path d="M6 7h36a3 3 0 0 1 3 3v22a3 3 0 0 1-3 3H24L13 44v-9H6a3 3 0 0 1-3-3V10a3 3 0 0 1 3-3z"/><path d="M12 17h24M12 25h15" stroke="var(--gl,#fff)" stroke-width="3.400" stroke-linecap="round"/>' ],
	'calendar' => [ '日曆', '<path d="M8 8h32a4 4 0 0 1 4 4v28a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4V12a4 4 0 0 1 4-4z"/><path d="M14 3v9M34 3v9" stroke="currentColor" stroke-width="5" stroke-linecap="round"/><path d="M9 19h30v20H9z" fill="var(--gl,#fff)"/><path d="M14 24h5v4h-5zM22 24h5v4h-5zM30 24h5v4h-5zM14 31h5v4h-5zM22 31h5v4h-5z"/>' ],
	'bus'      => [ '交通車', '<path d="M8 6h32a5 5 0 0 1 5 5v25h-4v3a4 4 0 0 1-8 0v-3H15v3a4 4 0 0 1-8 0v-3H3V11a5 5 0 0 1 5-5z"/><path d="M8 12h14v12H8zM26 12h14v12H26z" fill="var(--gl,#fff)"/><circle cx="11" cy="30" r="2.600" fill="var(--gl,#fff)"/><circle cx="37" cy="30" r="2.600" fill="var(--gl,#fff)"/>' ],
	'phone'    => [ '電話', '<path d="M11 4h8l5 12-6 4c2 5 5 8 10 10l4-6 12 5v8a6 6 0 0 1-6 6C20 43 5 28 5 10a6 6 0 0 1 6-6z"/>' ],
	'book'     => [ '書本', '<path d="M24 11C18 7 11 6 3 7v31c8-1 15 0 21 4 6-4 13-5 21-4V7c-8-1-15 0-21 4z"/><path d="M24 12v28" stroke="var(--gl,#fff)" stroke-width="2.600"/>' ],
	'shirt'    => [ '制服', '<path d="M17 5 4 11l4 12 6-2v22h20V21l6 2 4-12-13-6c-2 4-12 4-14 0z"/>' ],
	'photo'    => [ '相片', '<path d="M7 7h34a4 4 0 0 1 4 4v26a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V11a4 4 0 0 1 4-4z"/><path d="M8 36l11-13 8 9 5-5 8 9z" fill="var(--gl,#fff)"/><circle cx="33" cy="17" r="4" fill="var(--gl,#fff)"/>' ],
	'play'     => [ '影片', '<path d="M8 8h32a6 6 0 0 1 6 6v20a6 6 0 0 1-6 6H8a6 6 0 0 1-6-6V14a6 6 0 0 1 6-6z"/><path d="M19 15l14 9-14 9z" fill="var(--gl,#fff)"/>' ],
	'people'   => [ '學生', '<circle cx="24" cy="15" r="8"/><path d="M9 43c0-11 7-16 15-16s15 5 15 16z"/><circle cx="8" cy="20" r="5.500"/><circle cx="40" cy="20" r="5.500"/><path d="M0 40c0-8 4-11 8-11M48 40c0-8-4-11-8-11" />' ],
	'cap'      => [ '學位帽', '<path d="M24 7 2 17l22 10 22-10z"/><path d="M10 24v10c0 4 28 4 28 0V24l-14 6.500z"/><path d="M43 19v14" stroke="currentColor" stroke-width="3"/>' ],
	'horn'     => [ '公告喇叭', '<path d="M4 18h9L36 6v34L13 29H4z"/><path d="M10 29h8l3 13h-7z"/><path d="M41 17a8 8 0 0 1 0 12" stroke="currentColor" stroke-width="4" stroke-linecap="round" fill="none"/>' ],
	'office'   => [ '處室大樓', '<path d="M7 5h22v38H7zM32 18h10v25H32z"/><path d="M12 11h4.500v4.500H12zM19.500 11H24v4.500h-4.500zM12 19.500h4.500V24H12zM19.500 19.500H24V24h-4.500zM15 31h6v12h-6zM35 24h4v4h-4zM35 32h4v4h-4z" fill="var(--gl,#fff)"/>' ],
	'paper'    => [ '公報', '<path d="M4 7h31v31a5 5 0 0 0 1.500 3.600H9A5 5 0 0 1 4 37z"/><path d="M38 16h6v21a4 4 0 0 1-6 3.500z"/><path d="M10 14h19v9H10z" fill="var(--gl,#fff)"/><path d="M10 29h19M10 35h13" stroke="var(--gl,#fff)" stroke-width="3" stroke-linecap="round"/>' ],
	'medal'    => [ '獎牌', '<path d="M11 3h9l4 9 4-9h9l-8 17H19z"/><circle cx="24" cy="31" r="14"/><path d="M24 22.500l2.500 5.200 5.700.8-4.100 4 1 5.700-5.100-2.700-5.100 2.700 1-5.700-4.100-4 5.700-.8z" fill="var(--gl,#fff)"/>' ],
	'coin'     => [ '獎學金', '<path d="M9 4h30v24H9z"/><path d="M15 11h18M15 18h11" stroke="var(--gl,#fff)" stroke-width="3" stroke-linecap="round"/><circle cx="33" cy="32" r="13" stroke="var(--gl,#fff)" stroke-width="3"/><path d="M33 25v14M28 29h10M28 34.500h10" stroke="var(--gl,#fff)" stroke-width="2.600" stroke-linecap="round"/>' ],
	'case'     => [ '公事包', '<path d="M17 12V8a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v4h11a3 3 0 0 1 3 3v24a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V15a3 3 0 0 1 3-3zm4 0h6V9h-6z"/><path d="M3 26h17v4h8v-4h17" stroke="var(--gl,#fff)" stroke-width="2.600" fill="none"/>' ],
];

function hechuan_glyph( string $name ): string {
	return isset( HECHUAN_GLYPHS[ $name ] ) ? '<svg class="gl" viewBox="0 0 48 48" aria-hidden="true">' . HECHUAN_GLYPHS[ $name ][1] . '</svg>' : '';
}

/** 語言切換：有對應頁就去對應頁，沒有就去另一站的首頁 */
function hechuan_lang_url(): string {
	$url = apply_filters( 'hechuan_lang_url', '' );
	if ( $url ) {
		return $url;
	}
	$other = hechuan_is_en() ? get_home_url( 1, '/' ) : get_home_url( 2, '/' );
	if ( is_singular() ) {
		$path = (string) get_post_meta( get_queried_object_id(), '_hk_alt', true );
		if ( '' !== $path ) {
			return untrailingslashit( $other ) . '/' . ltrim( $path, '/' );
		}
	}
	return is_single() ? untrailingslashit( $other ) . '/news/' : $other;
}

/** 主選單：加上展開按鈕，鍵盤與觸控都能開子選單 */
class Hechuan_Menu_Walker extends Walker_Nav_Menu {
	public function __construct( private string $icon = 'down' ) {}
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes = array_filter( (array) $item->classes );
		$has     = in_array( 'menu-item-has-children', $classes, true );
		$cur     = array_intersect( [ 'current-menu-item', 'current-menu-ancestor', 'current-page-ancestor' ], $classes );
		$output .= '<li class="' . ( $has ? 'has-sub ' : '' ) . ( $cur ? 'cur' : '' ) . '">';
		$output .= '<a href="' . esc_url( $item->url ) . '"' . ( in_array( 'current-menu-item', $classes, true ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $item->title ) . '</a>';
		if ( $has ) {
			$output .= '<button type="button" class="sub-btn" aria-expanded="false" aria-label="' . esc_attr( sprintf( hechuan_t( 'sub' ), $item->title ) ) . '">' . hechuan_icon( $this->icon ) . '</button>';
		}
	}
}

/**
 * 內頁上方的頁籤：直接讀主選單，列出同一個大項底下的頁面。
 * 頁面本身已經有公告頁籤時（最新消息）就不重複顯示。
 */
function hechuan_section_nav(): string {
	$locs = get_nav_menu_locations();
	$id   = get_queried_object_id();
	if ( ! is_page() || empty( $locs['main'] ) || str_contains( (string) get_post_meta( $id, '_elementor_data', true ), '"cat":"@link"' ) ) {
		return '';
	}
	$items = (array) wp_get_nav_menu_items( $locs['main'] );
	$here  = untrailingslashit( get_permalink( $id ) );
	$top   = 0;
	foreach ( $items as $i ) {
		if ( untrailingslashit( $i->url ) === $here ) {
			$top = (int) $i->menu_item_parent ?: $i->ID;
			break;
		}
	}
	$list = array_filter( $items, fn( $i ) => (int) $i->menu_item_parent === $top );
	if ( ! $top || count( $list ) < 2 ) {
		return '';
	}
	$out = '<div class="snav"><div class="wrap"><div class="tabs" data-tabs><nav class="tabs-in" aria-label="' . esc_attr( hechuan_is_en() ? 'In this section' : '同類頁面' ) . '">';
	foreach ( $list as $i ) {
		$on   = untrailingslashit( $i->url ) === $here;
		$out .= '<a href="' . esc_url( $i->url ) . '"' . ( $on ? ' class="on" aria-current="page"' : '' ) . '>' . apply_filters( 'hechuan_snav_icon', '', $i ) . '<span>' . esc_html( $i->title ) . '</span></a>';
	}
	return $out . '</nav><div class="tabs-bar" aria-hidden="true" hidden><i></i></div></div></div></div>';
}

/** 上層頁面在麵包屑裡用主選單的名稱（例：招生專區），沒有放進選單就用頁面標題 */
function hechuan_menu_title( int $id ): string {
	$locs = get_nav_menu_locations();
	foreach ( empty( $locs['main'] ) ? [] : (array) wp_get_nav_menu_items( $locs['main'] ) as $i ) {
		if ( ! (int) $i->menu_item_parent && (int) $i->object_id === $id && 'page' === $i->object ) {
			return $i->title;
		}
	}
	return get_the_title( $id );
}

/** 頁面標題區：麵包屑 */
function hechuan_crumbs(): void {
	$c = [ [ hechuan_t( 'home' ), home_url( '/' ) ] ];
	if ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $a ) {
			$c[] = [ hechuan_menu_title( $a ), get_permalink( $a ) ];
		}
		$c[] = [ get_the_title(), '' ];
	} elseif ( is_single() ) {
		$cat = function_exists( 'hk_main_cat' ) ? hk_main_cat( get_the_ID() ) : null;
		if ( $cat ) {
			$c[] = [ $cat->name, function_exists( 'hk_cat_url' ) ? hk_cat_url( $cat ) : get_category_link( $cat ) ];
		}
		$c[] = [ get_the_title(), '' ];
	} elseif ( is_search() ) {
		$c[] = [ hechuan_t( 'search' ), '' ];
	} else {
		$c[] = [ wp_strip_all_tags( get_the_archive_title() ), '' ];
	}
	echo '<nav class="crumbs" aria-label="' . esc_attr( hechuan_is_en() ? 'Breadcrumb' : '目前位置' ) . '"><ol>';
	foreach ( $c as [ $t, $u ] ) {
		echo '<li>' . ( $u ? '<a href="' . esc_url( $u ) . '">' . esc_html( $t ) . '</a>' : '<span aria-current="page">' . esc_html( $t ) . '</span>' ) . '</li>';
	}
	echo '</ol></nav>';
}

/** 頁首橫幅的背景圖：頁面有精選圖片就用，沒有就用校園插圖 */
function hechuan_banner(): string {
	$img = is_page() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'full' ) : '';
	return $img ?: hechuan_uri( 'assets/campus.webp' );
}

// 背景圖是版面的一部分，不要等捲動才出現
add_filter( 'pre_option_elementor_lazy_load_background_images', fn() => '0' );
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
add_filter( 'excerpt_length', fn() => 60 );
add_filter( 'excerpt_more', fn() => '…' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
