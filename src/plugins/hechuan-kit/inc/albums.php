<?php
/** 自動相簿：文章放進「相簿」分類就會出現；順序可以在 Elementor 編輯器拖拉，或在後台用按鈕調整 */
defined( 'ABSPATH' ) || exit;

/** 相簿的顯示順序：置頂 → 手動排序 → 其餘照發佈時間新到舊 */
function hk_album_ids(): array {
	$all = get_posts( [ 'post_type' => 'post', 'category_name' => 'album', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ] );
	$set = (array) get_option( 'hk_albums', [] );
	$pin = array_values( array_intersect( array_map( 'intval', $set['pin'] ?? [] ), $all ) );
	$ord = array_values( array_diff( array_intersect( array_map( 'intval', $set['order'] ?? [] ), $all ), $pin ) );
	// 排序之後才新增的相簿放在手動排序的前面，新照片才看得到
	$new = array_values( array_diff( $all, $pin, $ord ) );
	return array_merge( $pin, $new, $ord );
}

function hk_album_count( int $id ): int {
	$html = (string) get_post_field( 'post_content', $id );
	return preg_match_all( '/<img\b/i', $html );
}

function hk_album_card( int $id ): string {
	$set = (array) get_option( 'hk_albums', [] );
	$pin = in_array( $id, array_map( 'intval', $set['pin'] ?? [] ), true );
	return '<li class="al" data-id="' . $id . '"' . ( $pin ? ' data-pin="1"' : '' ) . '><a href="' . esc_url( get_permalink( $id ) ) . '"><span class="al-img">' . hk_thumb( $id ) . '</span><span class="al-t"><b>' . hk_keep( get_the_title( $id ) ) . '</b><small>' . esc_html( sprintf( hk_t( 'photos' ), hk_album_count( $id ) ) ) . '</small></span></a></li>';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'hk/v1', '/albums', [
		'methods'             => 'POST',
		'permission_callback' => fn() => current_user_can( 'edit_others_posts' ),
		'args'                => [
			'order' => [ 'type' => 'array', 'items' => [ 'type' => 'integer' ], 'required' => true ],
			'pin'   => [ 'type' => 'array', 'items' => [ 'type' => 'integer' ], 'default' => [] ],
		],
		'callback'            => function ( WP_REST_Request $r ) {
			$valid = hk_album_ids();
			$order = array_values( array_unique( array_intersect( array_map( 'intval', $r['order'] ), $valid ) ) );
			// 只拖到第一頁的相簿時，其他相簿維持原本的前後順序
			$order = array_merge( $order, array_values( array_diff( $valid, $order ) ) );
			$pin   = array_values( array_unique( array_intersect( array_map( 'intval', $r['pin'] ), $valid ) ) );
			update_option( 'hk_albums', [ 'order' => $order, 'pin' => $pin ], false );
			return [ 'ok' => true, 'ids' => hk_album_ids() ];
		},
	] );
} );

/** 後台：文章 → 相簿排序（不用打開 Elementor，也能只用鍵盤操作） */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php', '相簿排序', '相簿排序', 'edit_others_posts', 'hk-albums', 'hk_albums_screen' );
} );

function hk_albums_screen(): void {
	$set = (array) get_option( 'hk_albums', [] );
	$pin = array_map( 'intval', $set['pin'] ?? [] );
	echo '<div class="wrap"><h1>相簿排序</h1><p>首頁和相簿頁會用同一個順序。可以拖拉，也可以用上移、下移按鈕。改完會自動儲存。</p><p id="hk-al-msg" role="status" aria-live="polite" class="description">&nbsp;</p><ol id="hk-al" data-nonce="' . esc_attr( wp_create_nonce( 'wp_rest' ) ) . '" data-url="' . esc_url( rest_url( 'hk/v1/albums' ) ) . '">';
	foreach ( hk_album_ids() as $id ) {
		$t = get_the_title( $id );
		echo '<li data-id="' . (int) $id . '"' . ( in_array( $id, $pin, true ) ? ' data-pin="1"' : '' ) . ' draggable="true"><span class="hk-th">' . hk_thumb( $id, 'thumbnail' ) . '</span><b>' . esc_html( $t ) . '</b><span class="hk-n">' . esc_html( hk_date( $id ) ) . '・' . esc_html( sprintf( hk_t( 'photos' ), hk_album_count( $id ) ) ) . '</span><span class="hk-act"><button type="button" class="button" data-a="pin" aria-pressed="' . ( in_array( $id, $pin, true ) ? 'true' : 'false' ) . '">置頂</button><button type="button" class="button" data-a="up" aria-label="' . esc_attr( "上移：$t" ) . '">上移</button><button type="button" class="button" data-a="down" aria-label="' . esc_attr( "下移：$t" ) . '">下移</button><a class="button" href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">編輯</a></span></li>'; // phpcs:ignore
	}
	echo '</ol></div>';
}
