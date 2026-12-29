<?php
/**
 * 匯入示範內容（會先清掉這一站原本的文章、頁面、選單）。
 * 用法：wp eval-file tools/seed.php media/seed-a/zh.json media/a --url=http://localhost/
 */
[ $json, $dir ] = $args;
$d    = json_decode( file_get_contents( $json ), true );
$en   = 'en' === $d['lang'];
$home = untrailingslashit( wp_parse_url( home_url(), PHP_URL_PATH ) ?? '' );
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

// ── 作者用網站管理員，後台列表才看得到是誰發的
if ( $hk_author = get_user_by( 'login', get_super_admins()[0] ?? '' ) ) {
	wp_set_current_user( $hk_author->ID );
	kses_remove_filters();
}

// ── 設定
if ( ! $en && ! in_array( 'zh_TW', get_available_languages(), true ) ) {
	WP_CLI::error( '請先安裝中文語言包：wp language core install zh_TW' );
}
update_option( 'WPLANG', $en ? '' : 'zh_TW' );
update_option( 'blogname', $d['name'] );
update_option( 'blogdescription', '' );
update_option( 'timezone_string', 'Asia/Taipei' );
update_option( 'date_format', $en ? 'j F Y' : 'Y/m/d' );
update_option( 'start_of_week', 0 );
update_option( 'posts_per_page', 8 );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );
update_option( 'elementor_disable_color_schemes', 'yes' );
update_option( 'elementor_disable_typography_schemes', 'yes' );
update_option( 'elementor_onboarded', true );
update_option( 'elementor_allow_tracking', 'no' );
foreach ( $d['mods'] as $k => $v ) {
	set_theme_mod( $k, $v );
}

// ── 清空
foreach ( get_posts( [ 'post_type' => [ 'post', 'page', 'hk_staff', 'hk_event', 'hk_mail', 'nav_menu_item' ], 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ] ) as $id ) {
	wp_delete_post( $id, true );
}
foreach ( [ 'category', 'post_tag', 'hk_dept', 'nav_menu' ] as $tax ) {
	foreach ( get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false ] ) as $t ) {
		if ( (int) get_option( 'default_category' ) !== $t->term_id ) {
			wp_delete_term( $t->term_id, $tax );
		}
	}
}
delete_option( 'hk_albums' );
wp_delete_post( (int) get_theme_mod( 'hechuan_foot_map', 0 ), true );

// ── 媒體
$have = [];
foreach ( get_posts( [ 'post_type' => 'attachment', 'numberposts' => -1, 'post_status' => 'inherit', 'fields' => 'ids' ] ) as $id ) {
	$have[ get_post_meta( $id, '_hk_src', true ) ] = $id;
}
$media = function ( string $path, string $alt = '' ) use ( &$have ): int {
	$key = basename( $path );
	if ( isset( $have[ $key ] ) ) {
		return $have[ $key ];
	}
	if ( ! is_file( $path ) ) {
		WP_CLI::error( "找不到檔案 $path" );
	}
	$up   = wp_upload_bits( $key, null, file_get_contents( $path ), '2026/12' );
	if ( ! empty( $up['error'] ) ) {
		WP_CLI::error( $key . ' ' . $up['error'] );
	}
	$type = wp_check_filetype( $key )['type'] ?: 'text/vtt';
	$id   = wp_insert_attachment( [ 'post_mime_type' => $type, 'post_title' => pathinfo( $key, PATHINFO_FILENAME ), 'post_status' => 'inherit' ], $up['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_hk_src', $key );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return $have[ $key ] = $id;
};
$img  = fn( string $n, string $alt = '' ) => $media( "$dir/$n.webp", $alt );
$base = dirname( $dir );
add_filter( 'upload_mimes', fn( $m ) => $m + [ 'vtt' => 'text/vtt' ] );
$url = function ( string $token ) use ( $media, $base ): string {
	[ $kind, $n ] = explode( ':', substr( $token, 1 ), 2 );
	if ( 'file' === $kind ) {
		return wp_get_attachment_url( $media( "$base/files/$n.pdf" ) );
	}
	return wp_get_attachment_url( $media( "$base/video/$n" . ( str_contains( $n, '-' ) ? '.vtt' : '.mp4' ) ) );
};
$walk = function ( $v ) use ( &$walk, $img, $url, $home ) {
	if ( is_array( $v ) ) {
		if ( isset( $v['$img'] ) ) {
			$id = $img( $v['$img'] );
			return [ 'id' => $id, 'url' => wp_get_attachment_url( $id ), 'source' => 'library' ];
		}
		$out = array_map( $walk, $v );
		if ( array_is_list( $out ) ) {
			foreach ( $out as $i => $x ) {
				if ( is_array( $x ) && ! array_is_list( $x ) ) {
					$out[ $i ] = [ '_id' => substr( md5( wp_json_encode( $x ) . $i ), 0, 7 ) ] + $x;
				}
			}
		}
		return $out;
	}
	if ( is_string( $v ) ) {
		$v = str_replace( '{home}', $home, $v );
		$v = preg_replace_callback( '/\$(?:file|video):[a-z-]+/', fn( $m ) => $url( $m[0] ), $v );
	}
	return $v;
};

// ── 頁面（先建立，分類才能選到頁面）
$pid  = [];
$path = [];
foreach ( $d['pages'] as $i => $p ) {
	$p['k'] ??= $p['s'];
	$pid[ $p['k'] ] = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['t'], 'post_name' => $p['s'], 'post_parent' => isset( $p['up'] ) ? $pid[ $p['up'] ] : 0, 'menu_order' => $i, 'comment_status' => 'closed' ] );
	$path[ empty( $p['front'] ) ? '/' . get_page_uri( $pid[ $p['k'] ] ) . '/' : '/' ] = $pid[ $p['k'] ];
	if ( ! empty( $p['alt'] ) ) {
		update_post_meta( $pid[ $p['k'] ], '_hk_alt', $p['alt'] );
	}
	if ( ! empty( $p['img'] ) ) {
		set_post_thumbnail( $pid[ $p['k'] ], $img( $p['img'] ) );
	}
	if ( ! empty( $p['front'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $pid[ $p['k'] ] );
	}
}
update_option( 'page_for_posts', 0 );
if ( isset( $pid['privacy'] ) ) {
	update_option( 'wp_page_for_privacy_policy', $pid['privacy'] );
}

// ── 分類
$cid = [];
foreach ( $d['cats'] as $i => [ $slug, $name, $page, $tab ] ) {
	if ( 0 === $i ) {
		$cid[ $slug ] = (int) get_option( 'default_category' );
		wp_update_term( $cid[ $slug ], 'category', [ 'name' => $name, 'slug' => $slug ] );
	} else {
		$cid[ $slug ] = wp_insert_term( $name, 'category', [ 'slug' => $slug ] )['term_id'];
	}
	update_term_meta( $cid[ $slug ], 'hk_page', $path[ $page ] ?? 0 );
	update_term_meta( $cid[ $slug ], 'hk_tab', $tab ? '1' : '' );
}

// ── 文章
foreach ( $d['posts'] as $i => $p ) {
	$id = wp_insert_post( wp_slash( [
		'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $p['t'], 'post_name' => $p['s'], 'post_content' => $walk( $p['b'] ),
		'post_date' => $p['d'] . sprintf( ' %02d:%02d:00', 9 + $i % 7, ( $i * 13 ) % 60 ), 'post_category' => [ $cid[ $p['c'] ] ], 'tags_input' => [ $p['o'] ],
	] ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $p['s'] . ' ' . $id->get_error_message() );
	}
	set_post_thumbnail( $id, $img( implode( '-', $p['img'] ) ) );
	foreach ( [ 'hk_deadline' => $p['due'] ?? '', 'hk_files' => $walk( $p['files'] ?? '' ), '_hk_alt' => $p['alt'] ?? '' ] as $k => $v ) {
		if ( $v ) {
			update_post_meta( $id, $k, $v );
		}
	}
}

// ── 相簿
foreach ( $d['albums'] as $a ) {
	$g = '';
	for ( $i = 1; $i <= $a['n']; $i++ ) {
		$cap = $a['cap'][ $i - 1 ] ?? '';
		$m   = $img( "al-{$a['k']}-$i" );
		$src = wp_get_attachment_image_url( $m, 'large' );
		$g  .= '<!-- wp:image {"id":' . $m . ',"sizeSlug":"large","linkDestination":"media"} --><figure class="wp-block-image size-large"><a href="' . wp_get_attachment_url( $m ) . '"><img src="' . $src . '" alt="' . esc_attr( $cap ?: $a['t'] . ( $en ? ", photo $i" : "，第 $i 張" ) ) . '" class="wp-image-' . $m . '"/></a>' . ( $cap ? '<figcaption class="wp-element-caption">' . esc_html( $cap ) . '</figcaption>' : '' ) . '</figure><!-- /wp:image -->';
	}
	$html = '<!-- wp:gallery {"linkTo":"media","columns":4} --><figure class="wp-block-gallery has-nested-images columns-4 is-cropped">' . $g . '</figure><!-- /wp:gallery -->';
	$id   = wp_insert_post( wp_slash( [ 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $a['t'], 'post_name' => $a['s'], 'post_content' => $html, 'post_date' => $a['d'] . ' 17:30:00', 'post_category' => [ $cid['album'] ] ] ) );
	if ( empty( $a['nocover'] ) ) {
		set_post_thumbnail( $id, $img( "al-{$a['k']}-1" ) );
	}
	if ( $a['alt'] ) {
		update_post_meta( $id, '_hk_alt', $a['alt'] );
	}
}

// ── 師資、行事曆
$dept = [];
foreach ( $d['staff'] as $i => $s ) {
	[ $slug, $name, $t, $role, $subj, $about, $ext, $face ] = $s;
	$more = $s[8] ?? [];
	$dept[ $slug ] ??= wp_insert_term( $name, 'hk_dept', [ 'slug' => $slug ] )['term_id'];
	$id = wp_insert_post( [ 'post_type' => 'hk_staff', 'post_status' => 'publish', 'post_title' => $t, 'menu_order' => $i ] );
	wp_set_object_terms( $id, [ $dept[ $slug ] ], 'hk_dept' );
	set_post_thumbnail( $id, $img( "face-$face" ) );
	foreach ( [ 'hk_role' => $role, 'hk_subject' => $subj, 'hk_about' => $about, 'hk_ext' => $ext, 'hk_en' => $more['en'] ?? '', 'hk_degree' => $more['degree'] ?? '', 'hk_email' => $more['email'] ?? '' ] as $k => $v ) {
		if ( $v ) {
			update_post_meta( $id, $k, $v );
		}
	}
}
foreach ( $d['events'] as [ $t, $a, $b, $place, $kind ] ) {
	$id = wp_insert_post( [ 'post_type' => 'hk_event', 'post_status' => 'publish', 'post_title' => $t ] );
	foreach ( [ 'hk_start' => $a, 'hk_end' => $b, 'hk_place' => $place, 'hk_kind' => $kind ] as $k => $v ) {
		if ( $v ) {
			update_post_meta( $id, $k, $v );
		}
	}
}

// ── 每一頁的 Elementor 內容
foreach ( $d['pages'] as $p ) {
	$out = [];
	foreach ( $p['e'] ?? [] as $i => $w ) {
		$h     = md5( ( $p['k'] ?? $p['s'] ) . $i . $w['w'] );
		$out[] = [
			'id' => substr( $h, 0, 7 ), 'elType' => 'container', 'isInner' => false,
			'settings' => ( empty( $w['bg'] ) ? [] : [ 'background_background' => 'classic', 'background_image' => $walk( [ '$img' => $w['bg'] ] ), 'background_position' => 'center center', 'background_size' => 'cover', 'background_repeat' => 'no-repeat' ] ) + ( empty( $w['color'] ) ? [] : [ 'background_background' => 'classic', 'background_color' => $w['color'] ] ) + [ 'content_width' => 'full', 'flex_direction' => 'column', 'flex_gap' => [ 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ], 'padding' => [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ] ],
			'elements' => [ [ 'id' => substr( $h, 8, 7 ), 'elType' => 'widget', 'widgetType' => $w['w'], 'settings' => (object) $walk( $w['s'] ), 'elements' => [] ] ],
		];
	}
	$id = $pid[ $p['k'] ?? $p['s'] ];
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_template_type', 'wp-page' );
	update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $out ) ) );
}

// ── 頁尾地圖：Elementor 範本，裡面只有一個 Google 地圖元件
$px = fn( int $n ) => [ 'unit' => 'px', 'size' => $n ];
$no = [ 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ];
$id = wp_insert_post( [ 'post_type' => 'elementor_library', 'post_status' => 'publish', 'post_title' => $en ? 'Footer map' : '頁尾地圖' ] );
update_post_meta( $id, '_elementor_edit_mode', 'builder' );
update_post_meta( $id, '_elementor_template_type', 'container' );
update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( [ [
	'id' => 'f00tmap', 'elType' => 'container', 'isInner' => false, 'settings' => [ 'content_width' => 'full', 'padding' => $no ],
	'elements' => [ [ 'id' => 'f00tgeo', 'elType' => 'widget', 'widgetType' => 'google_maps', 'elements' => [], 'settings' => [ 'address' => $d['map']['q'], 'zoom' => $px( $d['map']['zoom'] ), 'height' => $px( $d['map']['h'][0] ), 'height_tablet' => $px( $d['map']['h'][1] ), 'height_mobile' => $px( $d['map']['h'][2] ) ] ] ],
] ] ) ) );
wp_set_object_terms( $id, 'container', 'elementor_library_type' );
set_theme_mod( 'hechuan_foot_map', $id );

// ── 收件匣的示範來信（人名、信箱都是虛構的）
$en    = str_contains( home_url( '/' ), '/en' );
$mails = 'chengyuan' === get_stylesheet() ? [
	[ '周子晴', 'tzuching@example.com', '碩士班招生', '想請問在職生可以報考一般生的碩士班嗎？需要工作年資證明嗎？', 'Grace Chou', 'Master’s admissions', 'Can someone who works full time apply for the regular master’s programme? Do I need proof of work experience?' ],
	[ '明德會計師事務所 林小姐', 'hr@example.com', '徵才與實習', '我們想找三位大三、大四同學暑期實習，請問怎麼把職缺放到系網？', 'Ms Lin, Mingde CPA', 'Jobs and internships', 'We would like to offer three summer internships. How can we post them on the department website?' ],
	[ '吳承恩', 'wu@example.com', '大學部招生', '個人申請的備審資料，需要附會計相關的活動證明嗎？', 'Ian Wu', 'Undergraduate admissions', 'Should my application include proof of accounting-related activities?' ],
] : [
	[ '陳美玲', 'meiling@example.com', '招生與報名', '孩子目前國三，想念設計相關的科別，請問可以先參加校園參觀嗎？', 'Meiling Chen', 'Admissions', 'My child is in ninth grade and wants to study design. Can we join a campus tour first?' ],
	[ '劉冠宇', 'kuanyu@example.com', '場地借用', '社區籃球隊想在週六下午借用體育館兩小時，請問怎麼申請？', 'Kevin Liu', 'Venue booking', 'Our community basketball team would like to use the gym for two hours on Saturday. How do we apply?' ],
	[ '張雅雯', 'yawen@example.com', '在校學生的問題', '寒假交通車的時間表，和平常上課日一樣嗎？', 'Vivian Chang', 'Current students', 'Is the winter break bus schedule the same as on school days?' ],
];
foreach ( $mails as $i => $m ) {
	[ $name, $topic, $text ] = $en ? [ $m[4], $m[5], $m[6] ] : [ $m[0], $m[2], $m[3] ];
	$id = wp_insert_post( [ 'post_type' => 'hk_mail', 'post_status' => 'private', 'post_title' => $name . ( $en ? ": " : "：" ) . $topic, 'post_date' => gmdate( 'Y-m-d H:i:s', time() + 8 * 3600 - ( $i * 26 + 3 ) * 3600 ) ] );
	foreach ( [ 'name' => $name, 'email' => $m[1], 'topic' => $topic, 'text' => $text ] as $k => $v ) {
		update_post_meta( $id, "hk_m_$k", $v );
	}
}

// ── 外觀 → 自訂 → 附加 CSS、自訂程式碼（檔案在 src/custom）
$cdir = dirname( __DIR__ ) . '/src/custom';
$site = 'chengyuan' === get_stylesheet() ? 'accounting' : 'highschool';
wp_update_custom_css_post( file_get_contents( "$cdir/$site/additional.css" ) );
foreach ( get_posts( [ 'post_type' => 'hk_code', 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ] ) as $id ) {
	wp_delete_post( $id, true );
}
foreach ( array_merge( glob( "$cdir/shared/*.html" ), glob( "$cdir/$site/*.html" ) ) as $f ) {
	[ $top, $code ] = explode( "\n", file_get_contents( $f ), 2 );
	preg_match( '/名稱：(.+?)｜位置：(\w+)｜套用：(\w+)｜順序：(\d+)/u', $top, $m );
	$id = wp_insert_post( [ 'post_type' => 'hk_code', 'post_status' => 'publish', 'post_title' => $m[1], 'menu_order' => (int) $m[4] ] );
	foreach ( [ 'hk_where' => $m[2], 'hk_scope' => $m[3], 'hk_code' => wp_slash( trim( $code ) ) ] as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
}

// ── 選單
$menu = function ( string $name, string $loc, array $items ) use ( $path ) {
	$m   = wp_create_nav_menu( $name );
	$add = function ( array $list, int $up ) use ( &$add, $m, $path ) {
		foreach ( $list as $it ) {
			[ $t, $u ] = $it;
			$a = [ 'menu-item-title' => $t, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $up ];
			$a += isset( $path[ $u ] ) ? [ 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $path[ $u ] ] : [ 'menu-item-type' => 'custom', 'menu-item-url' => home_url( $u ) ];
			$id = wp_update_nav_menu_item( $m, 0, $a );
			$add( $it[2] ?? [], $id );
		}
	};
	$add( $items, 0 );
	set_theme_mod( 'nav_menu_locations', [ $loc => $m ] + (array) get_theme_mod( 'nav_menu_locations', [] ) );
};
$menu( $en ? 'Main menu' : '主選單', 'main', $d['menu'] );
if ( ! empty( $d['links'] ) ) {
	$menu( $en ? 'Quick links' : '相關連結', 'links', $d['links'] );
}
$menu( $en ? 'Footer links' : '頁尾連結', 'footer', $d['foot'] );

// ── 固定網址
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/news/%postname%/' );
update_option( 'category_base', '/category' );
flush_rewrite_rules( false );
if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
}
WP_CLI::success( home_url() . '：' . count( $d['pages'] ) . ' 頁、' . count( $d['posts'] ) . ' 篇文章、' . count( $d['albums'] ) . ' 本相簿' );
