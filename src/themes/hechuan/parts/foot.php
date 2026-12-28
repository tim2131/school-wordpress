<?php
/** 頁尾：相關連結（座位橫幅＋按鈕）、聯絡資訊、地圖。按鈕內容在「外觀 → 選單 → 相關連結」改 */
defined( 'ABSPATH' ) || exit;
$en   = hechuan_is_en();
$info = array_filter( [
	'phone' => get_theme_mod( 'hechuan_phone', '' ),
	'fax'   => get_theme_mod( 'hechuan_fax', '' ),
	'mail'  => get_theme_mod( 'hechuan_email', '' ),
	'pin'   => get_theme_mod( 'hechuan_address', '' ),
] );
$name = get_bloginfo( 'name' );
$labels = [ 'phone' => [ '電話', 'Phone' ], 'fax' => [ '傳真', 'Fax' ], 'mail' => [ '電子信箱', 'Email' ], 'pin' => [ '地址', 'Address' ] ];
?>
<?php if ( has_nav_menu( 'links' ) ) : ?>
<section class="rel" aria-labelledby="rel-t">
	<div class="rel-h"><div class="wrap">
		<div class="rel-t"><h2 id="rel-t"><?php echo esc_html( $en ? hechuan_t( 'links' ) : $name . hechuan_t( 'links' ) ); ?></h2><p><?php echo esc_html( hechuan_t( 'linksen' ) ); ?></p></div>
		<ul class="rel-s" aria-label="<?php echo esc_attr( hechuan_t( 'follow' ) ); ?>">
			<?php foreach ( [ [ 'chat', '/contact/', '聯絡我們', 'Contact us' ], [ 'photo', '/gallery/', '校園相簿', 'Photo gallery' ], [ 'play', '/life/', '校園新鮮事', 'On campus' ] ] as [ $i, $u, $zh, $e ] ) : ?>
			<li><a href="<?php echo esc_url( home_url( $u ) ); ?>" aria-label="<?php echo esc_attr( $en ? $e : $zh ); ?>"><?php echo hechuan_glyph( $i ); // phpcs:ignore ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div></div>
	<div class="rel-b"><?php wp_nav_menu( [ 'theme_location' => 'links', 'container' => 'nav', 'container_class' => 'wrap', 'container_aria_label' => hechuan_t( 'links' ), 'menu_class' => 'rel-l', 'depth' => 1, 'link_before' => '<span>', 'link_after' => '</span>' . hechuan_icon( 'go' ), 'fallback_cb' => false ] ); ?></div>
</section>
<?php endif; ?>
<footer class="site-foot">
	<div class="wrap foot-in">
		<div class="foot-id">
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo hechuan_mark(); // phpcs:ignore ?><span class="logo-t"><?php echo esc_html( $name ); ?><small><?php echo esc_html( get_theme_mod( 'hechuan_name_sub', '' ) ); ?></small></span></a>
			<ul class="foot-info">
				<?php foreach ( $info as $k => $v ) : ?><li><?php echo hechuan_icon( $k ); // phpcs:ignore ?><span class="sr"><?php echo esc_html( $labels[ $k ][ $en ? 1 : 0 ] ); ?></span><span><?php echo str_replace( '@', '@<wbr>', esc_html( $v ) ); // phpcs:ignore ?></span></li><?php endforeach; ?>
			</ul>
			<a class="btn red round" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo esc_html( hechuan_t( 'contact' ) ); ?></a>
		</div>
		<div class="foot-map">
			<img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/map.svg" width="640" height="336" loading="lazy" alt="<?php echo esc_attr( $en ? 'Map: the school is a three-minute walk from Hechuan metro station, exit 2' : '地圖：學校在禾川捷運站 2 號出口，走路 3 分鐘' ); ?>">
			<p class="foot-c">Copyright © <?php echo esc_html( wp_date( 'Y' ) . ' ' . $name ); ?></p>
			<p class="foot-n"><?php echo esc_html( get_theme_mod( 'hechuan_note', '' ) ); ?></p>
			<?php wp_nav_menu( [ 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'foot-nav', 'depth' => 1, 'fallback_cb' => false ] ); ?>
		</div>
	</div>
</footer>
