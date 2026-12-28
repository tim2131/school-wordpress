<?php
/**
 * 父主題 OceanWP：和我原本做的學校網站一樣，拿它當底，頁首、頁尾、內容由子主題與 Elementor 處理。
 * OceanWP 自己的樣式、程式、選項頁這裡用不到，全部關掉：頁面比較輕，後台也不會有按了沒反應的設定。
 */
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', fn() => remove_action( 'after_setup_theme', [ 'OCEANWP_Theme_Class', 'classes' ], 4 ), 1 ); // 選項面板、推薦外掛通知
add_action( 'after_setup_theme', function () {
	foreach ( [ 'topbar_menu', 'main_menu', 'footer_menu', 'mobile_menu' ] as $m ) {
		unregister_nav_menu( $m );
	}
	foreach ( [ 'post-formats', 'automatic-feed-links', 'custom-header', 'custom-background', 'woocommerce' ] as $s ) {
		remove_theme_support( $s );
	}
	foreach ( get_intermediate_image_sizes() as $s ) {
		if ( str_starts_with( $s, 'ocean-' ) ) {
			remove_image_size( $s ); // 上傳一張圖少存好幾個用不到的尺寸
		}
	}
	remove_editor_styles();
	hechuan_oceanwp_off( [ 'wp_enqueue_scripts', 'wp_head', 'wp_footer', 'wp', 'init', 'widgets_init', 'wp_headers', 'pre_get_posts', 'body_class', 'post_class', 'wp_get_custom_css', 'wp_list_categories', 'embed_oembed_html', 'the_author_posts_link', 'wp_nav_menu_items', 'comment_form_default_fields', 'emoji_svg_url', 'header_video_settings', 'elementor/preview/enqueue_styles', 'admin_menu', 'admin_notices', 'admin_head', 'admin_init', 'admin_enqueue_scripts', 'enqueue_block_editor_assets', 'customize_register', 'wp_setup_nav_menu_item', 'wp_nav_menu_item_custom_fields', 'wp_update_nav_menu_item', 'wp_edit_nav_menu_walker' ] );
}, 99 );

/** 把 OceanWP 檔案裡掛上去的函式拿掉（用檔案位置判斷，OceanWP 更新後新增的也會一起處理） */
function hechuan_oceanwp_off( array $hooks ): void {
	global $wp_filter;
	$dir = wp_normalize_path( (string) realpath( get_template_directory() ) ) . '/';
	foreach ( $hooks as $hook ) {
		foreach ( $wp_filter[ $hook ]->callbacks ?? [] as $pri => $list ) {
			foreach ( $list as $cb ) {
				$f = $cb['function'];
				try {
					$r = is_array( $f ) ? new ReflectionMethod( $f[0], $f[1] ) : ( is_string( $f ) && str_contains( $f, '::' ) ? new ReflectionMethod( $f ) : new ReflectionFunction( $f ) );
				} catch ( ReflectionException ) {
					continue;
				}
				if ( str_starts_with( wp_normalize_path( (string) $r->getFileName() ), $dir ) ) {
					remove_filter( $hook, $f, $pri );
				}
			}
		}
	}
}

/** 頁面範本只留 Elementor 的 */
add_filter( 'theme_page_templates', fn( $t ) => array_filter( $t, fn( $k ) => str_starts_with( $k, 'elementor' ), ARRAY_FILTER_USE_KEY ), 99 );
