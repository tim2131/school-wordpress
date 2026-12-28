<?php
/** 頁首：左邊系徽和系名，右邊橫向選單；小螢幕改成漢堡選單 */
defined( 'ABSPATH' ) || exit;
$lang = '<a class="lang" href="' . esc_url( hechuan_lang_url() ) . '" hreflang="' . ( hechuan_is_en() ? 'zh-Hant' : 'en' ) . '" aria-label="' . esc_attr( hechuan_t( 'langlab' ) ) . '">' . esc_html( hechuan_is_en() ? '繁體中文' : 'English' ) . '</a>';
?>
<header class="site-head" id="top">
	<div class="head-in">
		<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php echo hechuan_mark(); // phpcs:ignore ?>
			<span class="logo-t"><?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php if ( hechuan_is_en() ) : ?><small><?php echo esc_html( get_theme_mod( 'hechuan_name_sub', '' ) ); ?></small><?php endif; ?></span>
		</a>
		<div class="main-nav" id="main-nav">
			<nav aria-label="<?php echo esc_attr( hechuan_t( 'menu' ) ); ?>">
			<?php wp_nav_menu( [ 'theme_location' => 'main', 'container' => false, 'menu_class' => 'menu', 'depth' => 2, 'walker' => new Hechuan_Menu_Walker(), 'fallback_cb' => false ] ); ?>
			</nav>
		</div>
		<div class="head-act">
			<?php echo $lang; // phpcs:ignore ?>
			<button type="button" class="hbtn" data-open="search" aria-expanded="false" aria-controls="site-search" aria-label="<?php echo esc_attr( hechuan_t( 'search' ) ); ?>"><?php echo hechuan_icon( 'search' ); // phpcs:ignore ?></button>
			<button type="button" class="hbtn burger" aria-expanded="false" aria-controls="main-nav" aria-label="<?php echo esc_attr( hechuan_t( 'menu' ) ); ?>" data-close="<?php echo esc_attr( hechuan_t( 'close' ) ); ?>"><span class="i-open"><?php echo hechuan_icon( 'menu' ); // phpcs:ignore ?></span><span class="i-close"><?php echo hechuan_icon( 'close' ); // phpcs:ignore ?></span></button>
		</div>
	</div>
	<div class="site-search" id="site-search" hidden><div class="wrap"><?php get_search_form(); ?></div></div>
</header>
