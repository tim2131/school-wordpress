<?php get_header(); ?>
<div class="nf"><div class="wrap nf-in">
	<div><p class="nf-n">404</p><h1><?php echo esc_html( hechuan_t( '404' ) ); ?></h1><p><?php echo esc_html( hechuan_t( '404tip' ) ); ?></p>
	<?php get_search_form(); ?>
	<p><a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( hechuan_t( 'gohome' ) ); ?></a></p></div>
	<img src="<?php echo esc_url( get_template_directory_uri() ); ?>/assets/lost.webp" width="560" height="400" alt="">
</div></div>
<?php get_footer();
