<?php
/** 內容類型：師資、行事曆活動；公告的期限與附件；分類標籤對應的頁面 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'hk_staff', [
		'label'         => '師資',
		'labels'        => [ 'name' => '師資', 'singular_name' => '老師', 'add_new_item' => '新增老師', 'edit_item' => '編輯老師', 'featured_image' => '照片', 'set_featured_image' => '設定照片' ],
		'public'        => false,
		'show_ui'       => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-groups',
		'menu_position' => 21,
		'supports'      => [ 'title', 'thumbnail', 'page-attributes', 'custom-fields' ],
	] );
	register_taxonomy( 'hk_dept', 'hk_staff', [ 'label' => '單位', 'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'hierarchical' => true, 'show_admin_column' => true ] );
	register_post_type( 'hk_event', [
		'label'         => '行事曆',
		'labels'        => [ 'name' => '行事曆', 'singular_name' => '活動', 'add_new_item' => '新增活動', 'edit_item' => '編輯活動' ],
		'public'        => false,
		'show_ui'       => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-calendar-alt',
		'menu_position' => 22,
		'supports'      => [ 'title', 'custom-fields' ],
	] );
	$can = fn() => current_user_can( 'edit_posts' );
	foreach ( [ 'hk_deadline', 'hk_files', '_hk_alt' ] as $k ) {
		register_post_meta( '', $k, [ 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $can, 'sanitize_callback' => 'hk_files' === $k ? 'sanitize_textarea_field' : 'sanitize_text_field' ] );
	}
	foreach ( [ 'hk_role', 'hk_subject', 'hk_ext', 'hk_about', 'hk_en', 'hk_degree', 'hk_email' ] as $k ) {
		register_post_meta( 'hk_staff', $k, [ 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $can, 'sanitize_callback' => 'sanitize_text_field' ] );
	}
	foreach ( [ 'hk_start', 'hk_end', 'hk_place', 'hk_kind' ] as $k ) {
		register_post_meta( 'hk_event', $k, [ 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $can, 'sanitize_callback' => 'sanitize_text_field' ] );
	}
} );

/** 編輯畫面的欄位：公告、老師、活動 */
const HK_FIELDS = [
	'post'     => [ '公告設定', [ 'hk_deadline' => [ '截止日（沒有就留空）', 'date' ], 'hk_files' => [ '附件：每行一個，格式「檔名｜網址」', 'textarea' ], '_hk_alt' => [ '另一種語言的網址（例：/news/bus/）', 'text' ] ] ],
	'page'     => [ '頁面設定', [ '_hk_alt' => [ '另一種語言的網址（例：/admissions/）', 'text' ] ] ],
	'hk_staff' => [ '老師資料', [ 'hk_role' => [ '職稱', 'text' ], 'hk_subject' => [ '科目／專長', 'text' ], 'hk_ext' => [ '分機', 'text' ], 'hk_about' => [ '一句介紹', 'text' ], 'hk_en' => [ '英文姓名', 'text' ], 'hk_degree' => [ '學歷', 'text' ], 'hk_email' => [ '電子信箱', 'text' ] ] ],
	'hk_event' => [ '活動時間', [ 'hk_start' => [ '開始日期', 'date' ], 'hk_end' => [ '結束日期（只有一天就留空）', 'date' ], 'hk_place' => [ '地點', 'text' ], 'hk_kind' => [ '類型', 'select' ] ] ],
];
const HK_KINDS = [ 'exam' => [ '考試', 'Exams' ], 'event' => [ '活動', 'Events' ], 'holiday' => [ '放假', 'Holidays' ], 'admission' => [ '招生', 'Admissions' ] ];

add_action( 'add_meta_boxes', function ( $type ) {
	if ( isset( HK_FIELDS[ $type ] ) ) {
		add_meta_box( 'hk_box', HK_FIELDS[ $type ][0], 'hk_meta_box', $type, 'side', 'high' );
	}
} );

function hk_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'hk_box', 'hk_box_nonce' );
	foreach ( HK_FIELDS[ $post->post_type ][1] as $key => [ $label, $kind ] ) {
		$v = (string) get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><b>' . esc_html( $label ) . '</b></label><br>';
		if ( 'textarea' === $kind ) {
			echo '<textarea class="widefat" rows="3" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( str_replace( '|', '｜', $v ) ) . '</textarea>';
		} elseif ( 'select' === $kind ) {
			echo '<select class="widefat" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( HK_KINDS as $k => $n ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $v, $k, false ) . '>' . esc_html( $n[0] ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input class="widefat" type="' . esc_attr( $kind ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '</p>';
	}
}

add_action( 'save_post', function ( int $id, WP_Post $post ) {
	if ( ! isset( HK_FIELDS[ $post->post_type ], $_POST['hk_box_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['hk_box_nonce'] ), 'hk_box' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) {
		return;
	}
	foreach ( HK_FIELDS[ $post->post_type ][1] as $key => $f ) {
		$v = isset( $_POST[ $key ] ) ? str_replace( '｜', '|', (string) wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$v = 'textarea' === $f[1] ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
		'' === $v ? delete_post_meta( $id, $key ) : update_post_meta( $id, $key, $v );
	}
}, 10, 2 );

/** 分類：點標籤要去哪一頁（原本寫死在程式裡的對應表，改成後台可以選） */
function hk_cat_fields( $term = null ): void {
	$page = $term instanceof WP_Term ? (int) get_term_meta( $term->term_id, 'hk_page', true ) : 0;
	$tab  = $term instanceof WP_Term ? (string) get_term_meta( $term->term_id, 'hk_tab', true ) : '1';
	$sel  = wp_dropdown_pages( [ 'name' => 'hk_page', 'id' => 'hk_page', 'selected' => $page, 'show_option_none' => '用預設的分類頁', 'option_none_value' => 0, 'echo' => 0 ] );
	$chk  = '<label><input type="checkbox" name="hk_tab" value="1"' . checked( $tab, '1', false ) . '> 打開頁面時，直接切到這個分類的頁籤</label>';
	wp_nonce_field( 'hk_cat', 'hk_cat_nonce' );
	if ( $term instanceof WP_Term ) {
		echo '<tr class="form-field"><th><label for="hk_page">點標籤時前往</label></th><td>' . $sel . '<p>' . $chk . '</p></td></tr>'; // phpcs:ignore
	} else {
		echo '<div class="form-field"><label for="hk_page">點標籤時前往</label>' . $sel . '<p>' . $chk . '</p></div>'; // phpcs:ignore
	}
}
add_action( 'category_add_form_fields', 'hk_cat_fields' );
add_action( 'category_edit_form_fields', 'hk_cat_fields' );
$hk_save_cat = function ( int $id ) {
	if ( isset( $_POST['hk_cat_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['hk_cat_nonce'] ), 'hk_cat' ) && current_user_can( 'manage_categories' ) ) {
		update_term_meta( $id, 'hk_page', absint( $_POST['hk_page'] ?? 0 ) );
		update_term_meta( $id, 'hk_tab', isset( $_POST['hk_tab'] ) ? '1' : '' );
	}
};
add_action( 'created_category', $hk_save_cat );
add_action( 'edited_category', $hk_save_cat );
