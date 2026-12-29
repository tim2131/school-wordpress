<?php
/** 後台：發布前先看到漏了什麼（英文還沒翻、沒有封面、測試文章、連結打不開） */
defined( 'ABSPATH' ) || exit;

/** 一篇文章的檢查結果 */
function hk_check( WP_Post $p ): array {
	$r = [];
	if ( preg_match( '/測試|^test\b|lorem ipsum/iu', $p->post_title ) ) {
		$r['test'] = '像是測試文章';
	}
	if ( ! hk_is_en() && ! get_post_meta( $p->ID, '_hk_alt', true ) ) {
		$r['lang'] = '英文還沒翻';
	}
	if ( ! has_post_thumbnail( $p->ID ) ) {
		$r['cover'] = '沒有封面（會放校徽）';
	}
	if ( hk_is_en() && preg_match( '/[\x{4e00}-\x{9fff}]/u', $p->post_title ) ) {
		$r['zh'] = '標題還是中文';
	}
	foreach ( hk_bad_links( $p ) as $u ) {
		$r['link'] = '連結打不開：' . $u;
	}
	return $r;
}

/** 站內連結有沒有對到文章或頁面 */
function hk_bad_links( WP_Post $p ): array {
	$bad  = [];
	$home = home_url( '/' );
	$text = $p->post_content . ' ' . str_replace( '|', ' href="', (string) get_post_meta( $p->ID, 'hk_files', true ) ) . '"';
	if ( preg_match_all( '/href="([^"#]+)/', $text, $m ) ) {
		foreach ( array_unique( $m[1] ) as $u ) {
			$u = trim( $u );
			if ( preg_match( '#https?://.*https?://#', $u ) ) {
				$bad[] = $u;
				continue;
			}
			$abs = str_starts_with( $u, '/' ) ? untrailingslashit( network_home_url() ) . $u : $u;
			if ( ! str_starts_with( $abs, $home ) || str_contains( $abs, '?' ) || str_contains( $abs, 'wp-content/' ) ) {
				continue;
			}
			if ( $abs !== $home && ! url_to_postid( $abs ) ) {
				$bad[] = $u;
			}
		}
	}
	return $bad;
}

add_filter( 'manage_post_posts_columns', function ( $c ) {
	$new = [];
	foreach ( $c as $k => $v ) {
		if ( in_array( $k, [ 'comments', 'author' ], true ) ) {
			continue;
		}
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['hk_due']   = '截止日';
			$new['hk_check'] = '發布前檢查';
		}
	}
	return $new;
} );
add_action( 'manage_post_posts_custom_column', function ( $col, $id ) {
	if ( 'hk_due' === $col ) {
		$d = (string) get_post_meta( $id, 'hk_deadline', true );
		echo $d ? esc_html( hk_ymd( $d ) ) . '<br>' . hk_due( $id ) : '—'; // phpcs:ignore
	}
	if ( 'hk_check' === $col ) {
		$r = hk_check( get_post( $id ) );
		echo $r ? '<ul class="hk-chk">' . implode( '', array_map( fn( $k, $t ) => '<li class="hk-c-' . esc_attr( $k ) . '">' . esc_html( $t ) . '</li>', array_keys( $r ), $r ) ) . '</ul>' : '<span class="hk-ok">沒問題</span>'; // phpcs:ignore
	}
}, 10, 2 );

add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'hk_todo', '網站待處理', function () {
		$todo = [];
		foreach ( get_posts( [ 'numberposts' => 60, 'post_status' => [ 'publish', 'draft', 'future' ] ] ) as $p ) {
			$r = array_diff_key( hk_check( $p ), [ 'cover' => 1 ] );
			if ( $r ) {
				$todo[] = [ $p, $r ];
			}
		}
		$mail = wp_count_posts( 'hk_mail' );
		echo '<p class="hk-sum"><b>' . count( $todo ) . '</b> 篇文章要看一下，收件匣有 <a href="' . esc_url( admin_url( 'edit.php?post_type=hk_mail' ) ) . '"><b>' . (int) ( $mail->private ?? 0 ) . '</b> 封來信</a></p>';
		if ( ! $todo ) {
			echo '<p>全部都沒問題。</p>';
			return;
		}
		echo '<ul class="hk-todo">';
		foreach ( array_slice( $todo, 0, 8 ) as [ $p, $r ] ) {
			echo '<li><a href="' . esc_url( (string) get_edit_post_link( $p->ID ) ) . '">' . esc_html( $p->post_title ) . '</a><span>' . esc_html( implode( '、', $r ) ) . '</span></li>';
		}
		echo '</ul><p><a class="button" href="' . esc_url( admin_url( 'edit.php' ) ) . '">看全部文章</a></p>';
	} );
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
} );

add_action( 'admin_enqueue_scripts', function () {
	wp_enqueue_style( 'hk-admin', HK_URL . 'assets/admin.css', [], substr( md5_file( HK_DIR . 'assets/admin.css' ), 0, 8 ) );
	$s = get_current_screen();
	if ( $s && 'posts_page_hk-albums' === $s->id ) {
		wp_enqueue_script( 'hk-albums', HK_URL . 'assets/albums-admin.js', [], substr( md5_file( HK_DIR . 'assets/albums-admin.js' ), 0, 8 ), true );
	}
} );

/** 後台保持乾淨：控制台只留和網站內容有關的，拿掉外掛的宣傳彈窗 */
add_action( 'do_meta_boxes', function ( $screen ) { // 控制台只留和網站內容有關的
	if ( 'dashboard' === $screen ) {
		foreach ( $GLOBALS['wp_meta_boxes']['dashboard'] ?? [] as $ctx => $pri ) {
			foreach ( $pri as $boxes ) {
				foreach ( array_keys( $boxes ) as $id ) {
					if ( ! in_array( $id, [ 'dashboard_right_now', 'dashboard_activity', 'dashboard_quick_press' ], true ) && ! str_starts_with( $id, 'hk' ) ) {
						remove_meta_box( $id, 'dashboard', $ctx );
					}
				}
			}
		}
	}
}, 99 );
add_filter( 'get_user_metadata', fn( $v, $id, $key ) => 'elementor_introduction' === $key ? [ array_fill_keys( [ 'e-editor-one-notice-pointer', 'black_friday_pointer_2025', 'birthday_pointer_2025' ], true ) ] : $v, 10, 3 );
