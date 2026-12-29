<?php
/** 註冊 Elementor 元件（免費版即可） */
defined( 'ABSPATH' ) || exit;

add_action( 'elementor/elements/categories_registered', function ( $m ) {
	$m->add_category( 'hechuan', [ 'title' => '學校元件', 'icon' => 'eicon-site-logo' ] );
	// 排到最上面：編輯的人一打開就看得到，不用往下捲
	( function () {
		$this->categories = [ 'hechuan' => $this->categories['hechuan'] ] + $this->categories;
	} )->call( $m );
}, 999 );

add_action( 'elementor/widgets/register', function ( $manager ) {
	require_once HK_DIR . 'widgets/base.php';
	foreach ( glob( HK_DIR . 'widgets/w-*.php' ) as $f ) {
		require_once $f;
	}
	foreach ( get_declared_classes() as $c ) {
		if ( is_subclass_of( $c, 'HK_Widget' ) ) {
			$manager->register( new $c() );
		}
	}
} );

/** 編輯器預覽：相簿可以直接拖拉 */
add_action( 'elementor/preview/enqueue_scripts', function () {
	wp_enqueue_script( 'hk-editor', HK_URL . 'assets/editor.js', [], substr( md5_file( HK_DIR . 'assets/editor.js' ), 0, 8 ), true );
	wp_localize_script( 'hk-editor', 'HKE', [ 'url' => rest_url( 'hk/v1/albums' ), 'nonce' => wp_create_nonce( 'wp_rest' ), 'drag' => '拖拉排序', 'pin' => '置頂', 'unpin' => '取消置頂', 'saved' => '順序已儲存', 'fail' => '沒有存成功，請重新整理再試' ] );
	wp_enqueue_style( 'hk-editor', HK_URL . 'assets/editor.css', [], substr( md5_file( HK_DIR . 'assets/editor.css' ), 0, 8 ) );
} );

function hk_editing(): bool {
	return class_exists( '\Elementor\Plugin' ) && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() );
}

/** 不載入用不到的 Google 字型 */
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

/** Google 地圖元件：地圖上的文字跟著網站的語言 */
add_filter( 'elementor/widget/render_content', function ( $html, $widget ) {
	return 'google_maps' === $widget->get_name() ? str_replace( 'output=embed', 'output=embed&amp;hl=' . ( str_starts_with( get_locale(), 'en' ) ? 'en' : 'zh-TW' ), $html ) : $html;
}, 10, 2 );
