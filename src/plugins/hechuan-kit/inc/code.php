<?php
/**
 * 自訂程式碼：對應 Elementor Pro 的 Custom Code，免費版也能用。
 * 每一段選「放在哪裡」和「套用到哪些頁面」，不用改佈景主題檔案。只有能輸入原始 HTML 的管理員可以編輯。
 */
defined( 'ABSPATH' ) || exit;

const HK_CODE_WHERE = [ 'head' => '<head> 裡面', 'body_start' => '<body> 開頭', 'body_end' => '</body> 前面' ];
const HK_CODE_SCOPE = [ 'all' => '整個網站', 'front' => '首頁', 'single' => '文章內頁', 'page' => '指定頁面' ];

add_action( 'init', function () {
	$cap = 'unfiltered_html';
	register_post_type( 'hk_code', [
		'labels'          => [ 'name' => '自訂程式碼', 'singular_name' => '自訂程式碼', 'add_new' => '新增一段', 'add_new_item' => '新增程式碼', 'edit_item' => '編輯程式碼', 'search_items' => '搜尋程式碼', 'not_found' => '還沒有程式碼', 'all_items' => '全部程式碼' ],
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-editor-code',
		'menu_position'   => 61,
		'supports'        => [ 'title', 'revisions' ],
		'capabilities'    => array_fill_keys( [ 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'create_posts', 'delete_others_posts', 'delete_published_posts', 'edit_published_posts' ], $cap ),
		'map_meta_cap'    => false,
	] );
} );

/** 前台輸出 */
function hk_code_print( string $where ): void {
	static $all;
	$all ??= get_posts( [ 'post_type' => 'hk_code', 'numberposts' => -1, 'orderby' => 'menu_order date', 'order' => 'ASC' ] );
	foreach ( $all as $p ) {
		if ( $where !== get_post_meta( $p->ID, 'hk_where', true ) ) {
			continue;
		}
		$ok = match ( get_post_meta( $p->ID, 'hk_scope', true ) ) {
			'front'  => is_front_page(),
			'single' => is_single(),
			'page'   => is_page( wp_parse_id_list( get_post_meta( $p->ID, 'hk_pages', true ) ) ?: [ -1 ] ),
			default  => true,
		};
		if ( $ok ) {
			echo "\n" . get_post_meta( $p->ID, 'hk_code', true ) . "\n"; // phpcs:ignore -- 管理員自己寫的程式碼，存檔時已確認權限
		}
	}
}
add_action( 'wp_head', fn() => hk_code_print( 'head' ), 99 );
add_action( 'wp_body_open', fn() => hk_code_print( 'body_start' ) );
add_action( 'wp_footer', fn() => hk_code_print( 'body_end' ), 99 );

/** 編輯畫面 */
add_action( 'add_meta_boxes_hk_code', function () {
	add_meta_box( 'hk_code_box', '程式碼', function ( WP_Post $p ) {
		wp_nonce_field( 'hk_code', 'hk_code_nonce' );
		$v = fn( $k, $d = '' ) => get_post_meta( $p->ID, $k, true ) ?: $d;
		echo '<div class="hk-code-opt"><label>放在哪裡 <select name="hk_where">';
		foreach ( HK_CODE_WHERE as $k => $t ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $v( 'hk_where', 'body_end' ), $k, false ) . '>' . esc_html( $t ) . '</option>';
		}
		echo '</select></label><label>套用到 <select name="hk_scope">';
		foreach ( HK_CODE_SCOPE as $k => $t ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $v( 'hk_scope', 'all' ), $k, false ) . '>' . esc_html( $t ) . '</option>';
		}
		echo '</select></label><label>頁面編號 <input type="text" name="hk_pages" value="' . esc_attr( $v( 'hk_pages' ) ) . '" placeholder="選「指定頁面」才要填，例：12, 35"></label>';
		echo '<label>順序 <input type="number" name="hk_order" min="0" max="99" value="' . (int) $p->menu_order . '"></label></div>';
		echo '<textarea id="hk_code" name="hk_code" rows="22" spellcheck="false">' . esc_textarea( $v( 'hk_code' ) ) . '</textarea><p class="description">可以放 &lt;script&gt;、&lt;style&gt; 或 HTML。只改外觀的話，用「外觀 → 自訂 → 附加 CSS」就好。</p>';
	}, 'hk_code', 'normal', 'high' );
} );
add_action( 'admin_enqueue_scripts', function () {
	if ( 'hk_code' === ( get_current_screen()->id ?? '' ) ) {
		$s = wp_enqueue_code_editor( [ 'type' => 'text/html' ] );
		if ( $s ) {
			wp_add_inline_script( 'code-editor', 'jQuery(()=>wp.codeEditor.initialize("hk_code",' . wp_json_encode( $s ) . '))' );
		}
	}
} );
add_action( 'save_post_hk_code', function ( $id ) {
	if ( ! isset( $_POST['hk_code_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['hk_code_nonce'] ), 'hk_code' ) || ! current_user_can( 'unfiltered_html' ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
		return;
	}
	$where = sanitize_key( $_POST['hk_where'] ?? '' );
	$scope = sanitize_key( $_POST['hk_scope'] ?? '' );
	update_post_meta( $id, 'hk_where', isset( HK_CODE_WHERE[ $where ] ) ? $where : 'body_end' );
	update_post_meta( $id, 'hk_scope', isset( HK_CODE_SCOPE[ $scope ] ) ? $scope : 'all' );
	update_post_meta( $id, 'hk_pages', implode( ',', wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['hk_pages'] ?? '' ) ) ) ) );
	update_post_meta( $id, 'hk_code', wp_slash( (string) wp_unslash( $_POST['hk_code'] ?? '' ) ) ); // phpcs:ignore -- 原樣保存，前面已確認 unfiltered_html
	global $wpdb;
	$wpdb->update( $wpdb->posts, [ 'menu_order' => min( 99, absint( $_POST['hk_order'] ?? 0 ) ) ], [ 'ID' => $id ] );
	clean_post_cache( $id );
} );

/** 列表欄位 */
add_filter( 'manage_hk_code_posts_columns', fn() => [ 'cb' => '<input type="checkbox">', 'title' => '名稱', 'hk_scope' => '套用到', 'hk_where' => '放在哪裡', 'hk_order' => '順序', 'date' => '日期' ] );
add_action( 'manage_hk_code_posts_custom_column', function ( $col, $id ) {
	if ( 'hk_order' === $col ) {
		echo (int) get_post_field( 'menu_order', $id );
	} elseif ( 'hk_where' === $col ) {
		echo esc_html( HK_CODE_WHERE[ get_post_meta( $id, 'hk_where', true ) ] ?? '' );
	} elseif ( 'hk_scope' === $col ) {
		$s = get_post_meta( $id, 'hk_scope', true );
		echo esc_html( ( HK_CODE_SCOPE[ $s ] ?? '' ) . ( 'page' === $s ? ' #' . get_post_meta( $id, 'hk_pages', true ) : '' ) );
	}
}, 10, 2 );
