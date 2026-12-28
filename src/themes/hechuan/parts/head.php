<?php
/** 頁首：深藍底圖、校名、漢堡選單；點開是全螢幕置中的選單 */
defined( 'ABSPATH' ) || exit;
?>
<header class="site-head" id="top">
	<div class="head-in">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php echo hechuan_mark(); // phpcs:ignore ?>
			<span class="logo-t"><?php echo esc_html( get_bloginfo( 'name' ) ); ?><small><?php echo esc_html( get_theme_mod( 'hechuan_name_sub', '' ) ); ?></small></span>
		</a>
		<div class="head-act">
			<a class="lang" href="<?php echo esc_url( hechuan_lang_url() ); ?>" hreflang="<?php echo hechuan_is_en() ? 'zh-Hant' : 'en'; ?>" aria-label="<?php echo esc_attr( hechuan_t( 'langlab' ) ); ?>"><?php echo esc_html( hechuan_t( 'lang' ) ); ?></a>
			<button type="button" class="hbtn burger" aria-expanded="false" aria-controls="main-nav" aria-label="<?php echo esc_attr( hechuan_t( 'menu' ) ); ?>"><?php echo hechuan_icon( 'menu' ); // phpcs:ignore ?></button>
		</div>
	</div>
	<div class="main-nav over" id="main-nav">
		<div class="over-bar"><button type="button" class="hbtn" data-nav-close aria-label="<?php echo esc_attr( hechuan_t( 'close' ) ); ?>"><?php echo hechuan_icon( 'close' ); // phpcs:ignore ?></button></div>
		<div class="over-in">
		<nav aria-label="<?php echo esc_attr( hechuan_t( 'menu' ) ); ?>">
		<?php
		wp_nav_menu( [
			'theme_location' => 'main',
			'container'      => false,
			'menu_class'     => 'menu',
			'depth'          => 3,
			'walker'         => new Hechuan_Menu_Walker( 'plus' ),
			'fallback_cb'    => false,
		] );
		?>
		</nav>
		<p class="over-l"><a href="<?php echo esc_url( hechuan_lang_url() ); ?>" hreflang="<?php echo hechuan_is_en() ? 'zh-Hant' : 'en'; ?>"><?php echo esc_html( hechuan_t( 'lang' ) ); ?></a></p>
		<?php get_search_form(); ?>
	</div></div>
</header>
