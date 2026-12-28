<?php
/** 聯絡與預約表單：送出後存在後台「收件匣」，不寄出個資到外部服務 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'hk_mail', [
		'label'           => '收件匣',
		'labels'          => [ 'name' => '收件匣', 'singular_name' => '來信', 'edit_item' => '來信內容' ],
		'public'          => false,
		'show_ui'         => true,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 23,
		'supports'        => [ 'title' ],
		'capability_type' => 'post',
		'capabilities'    => [ 'create_posts' => 'do_not_allow' ],
		'map_meta_cap'    => true,
	] );
} );

const HK_FORM_FIELDS = [
	'name'  => [ '姓名', 'Your name', 60 ],
	'email' => [ '電子信箱', 'Email', 120 ],
	'topic' => [ '想問什麼', 'Topic', 60 ],
	'date'  => [ '希望參觀的日期', 'Preferred date', 10 ],
	'text'  => [ '內容', 'Message', 1500 ],
];

function hk_form_error( string $k ): string {
	$e = [
		'name'  => [ '請填姓名', 'Please add your name' ],
		'email' => [ '信箱格式不對，例：name@example.com', 'That email does not look right, e.g. name@example.com' ],
		'text'  => [ '請寫一下想問的內容', 'Please write your message' ],
		'busy'  => [ '送得太快了，請過一分鐘再試', 'That was quick. Please try again in a minute' ],
		'fail'  => [ '沒有送出，請再試一次', 'It did not go through. Please try again' ],
	];
	return $e[ $k ][ hk_is_en() ? 1 : 0 ];
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'hk/v1', '/contact', [
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$v = [];
			foreach ( HK_FORM_FIELDS as $k => $f ) {
				$raw     = (string) ( $r[ $k ] ?? '' );
				$v[ $k ] = mb_substr( 'text' === $k ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw ), 0, $f[2] );
			}
			if ( '' !== (string) ( $r['website'] ?? '' ) ) { // 機器人才會填的隱藏欄位
				return [ 'ok' => true ];
			}
			$err = [];
			if ( '' === $v['name'] ) {
				$err['name'] = hk_form_error( 'name' );
			}
			if ( ! is_email( $v['email'] ) ) {
				$err['email'] = hk_form_error( 'email' );
			}
			if ( '' === $v['text'] ) {
				$err['text'] = hk_form_error( 'text' );
			}
			if ( $err ) {
				return new WP_REST_Response( [ 'ok' => false, 'errors' => $err ], 422 );
			}
			$key = 'hk_f_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore
			$n   = (int) get_transient( $key );
			if ( $n >= 5 ) {
				return new WP_REST_Response( [ 'ok' => false, 'errors' => [ 'form' => hk_form_error( 'busy' ) ] ], 429 );
			}
			set_transient( $key, $n + 1, MINUTE_IN_SECONDS );
			$id = wp_insert_post( [ 'post_type' => 'hk_mail', 'post_status' => 'private', 'post_title' => $v['name'] . ( hk_is_en() ? ': ' : '：' ) . ( $v['topic'] ?: mb_substr( $v['text'], 0, 20 ) ) ] );
			if ( ! $id || is_wp_error( $id ) ) {
				return new WP_REST_Response( [ 'ok' => false, 'errors' => [ 'form' => hk_form_error( 'fail' ) ] ], 500 );
			}
			foreach ( $v as $k => $x ) {
				update_post_meta( $id, 'hk_m_' . $k, $x );
			}
			return [ 'ok' => true ];
		},
	] );
} );

add_action( 'add_meta_boxes_hk_mail', function () {
	add_meta_box( 'hk_mail_box', '來信內容', function ( WP_Post $p ) {
		echo '<table class="form-table">';
		foreach ( HK_FORM_FIELDS as $k => $f ) {
			$x = (string) get_post_meta( $p->ID, 'hk_m_' . $k, true );
			if ( '' !== $x ) {
				echo '<tr><th>' . esc_html( $f[0] ) . '</th><td>' . ( 'email' === $k ? '<a href="mailto:' . esc_attr( $x ) . '">' . esc_html( $x ) . '</a>' : nl2br( esc_html( $x ) ) ) . '</td></tr>';
			}
		}
		echo '</table>';
	}, 'hk_mail', 'normal', 'high' );
} );
