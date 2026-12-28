<?php
/** 頁尾：系名、聯絡窗口（圖示方塊）、位置與地圖 */
defined( 'ABSPATH' ) || exit;
$en    = hechuan_is_en();
$name  = get_bloginfo( 'name' );
$units = array_filter( array_map( 'trim', explode( "\n", (string) get_theme_mod( 'hechuan_units', '' ) ) ) );
$info  = array_filter( [
	'fax'   => [ $en ? 'Fax' : '傳真', get_theme_mod( 'hechuan_fax', '' ) ],
	'pin'   => [ $en ? 'Office' : '系所位置', get_theme_mod( 'hechuan_address', '' ) ],
	'clock' => [ $en ? 'Hours' : '服務時間', get_theme_mod( 'hechuan_hours', '' ) ],
], fn( $x ) => '' !== $x[1] );
?>
<footer class="site-foot">
	<div class="wrap">
		<div class="ft-top">
			<p class="ft-n"><b><?php echo $en ? esc_html( $name ) : '澄遠大學<br>會計學系'; ?></b><span lang="en"><?php echo esc_html( get_theme_mod( 'hechuan_name_sub', '' ) ); ?></span></p>
			<ul class="ft-s" aria-label="<?php echo esc_attr( hechuan_t( 'follow' ) ); ?>">
				<?php foreach ( [ [ 'chat', '/contact/', '聯絡我們', 'Contact us' ], [ 'photo', '/gallery/', '相片集錦', 'Photo gallery' ], [ 'calendar', '/calendar/', '行事曆', 'Calendar' ] ] as [ $i, $u, $zh, $e ] ) : ?>
				<li><a href="<?php echo esc_url( home_url( $u ) ); ?>" aria-label="<?php echo esc_attr( $en ? $e : $zh ); ?>"><?php echo hechuan_glyph( $i ); // phpcs:ignore ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="ft-in">
			<div class="ft-c">
				<h2><?php echo $en ? 'Contact us' : '聯絡資訊'; ?></h2>
				<ul>
				<?php foreach ( $units as $u ) : [ $g, $n, $who, $tel, $mail ] = array_pad( array_map( 'trim', explode( '|', str_replace( '｜', '|', $u ) ) ), 5, '' ); ?>
					<li><h3><?php echo hechuan_glyph( $g ); // phpcs:ignore ?><span><?php echo esc_html( $n ); ?></span></h3><ul>
						<li><?php echo hechuan_icon( 'user' ); // phpcs:ignore ?><span><?php echo esc_html( $who ); ?></span></li>
						<li><?php echo hechuan_icon( 'phone' ); // phpcs:ignore ?><span><?php echo esc_html( $tel ); ?></span></li>
						<li><?php echo hechuan_icon( 'mail' ); // phpcs:ignore ?><span><?php echo str_replace( '@', '@<wbr>', esc_html( $mail ) ); // phpcs:ignore ?></span></li></ul></li>
				<?php endforeach; ?>
				</ul>
			</div>
			<div class="ft-m">
				<ul><?php foreach ( $info as $k => [ $l, $v ] ) : ?><li><?php echo hechuan_icon( $k ); // phpcs:ignore ?><span><?php echo esc_html( $l . ( $en ? ': ' : '：' ) . $v ); ?></span></li><?php endforeach; ?></ul>
				<img src="<?php echo esc_url( get_theme_file_uri( 'assets/map.svg' ) ); ?>" width="640" height="420" loading="lazy" alt="<?php echo $en ? 'Campus map: the Management Building is beside the main gate' : '校園地圖：管理大樓在校門口右手邊'; ?>">
			</div>
		</div>
		<?php wp_nav_menu( [ 'theme_location' => 'footer', 'container' => 'nav', 'container_aria_label' => $en ? 'Footer' : '頁尾連結', 'menu_class' => 'foot-nav', 'depth' => 1, 'fallback_cb' => false ] ); ?>
	</div>
	<div class="ft-end"><div class="wrap"><p>Copyright © <?php echo esc_html( wp_date( 'Y' ) . ' ' . $name ); ?></p><p><?php echo esc_html( get_theme_mod( 'hechuan_note', '' ) ); ?></p></div></div>
</footer>
