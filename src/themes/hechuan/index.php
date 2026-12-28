<?php
/** 分類、彙整、搜尋共用的列表頁 */
get_header();
$title = is_search() ? sprintf( hechuan_t( 'result' ), get_search_query( false ) ) : ( is_home() ? get_bloginfo( 'name' ) : wp_strip_all_tags( get_the_archive_title() ) );
get_template_part( 'parts/banner', null, [ 'title' => $title ] );
global $wp_query;
?>
<div class="wrap list-page">
	<?php if ( is_search() ) { get_search_form(); } ?>
	<?php if ( have_posts() ) : ?>
		<p class="found"><?php echo esc_html( sprintf( hechuan_t( 'count' ), $wp_query->found_posts ) ); ?></p>
		<ul class="rows">
		<?php while ( have_posts() ) : the_post(); ?>
			<li><?php echo function_exists( 'hk_row' ) ? hk_row( get_the_ID() ) : '<a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a>'; // phpcs:ignore ?></li>
		<?php endwhile; ?>
		</ul>
		<?php echo function_exists( 'hk_pager' ) ? hk_pager( max( 1, (int) get_query_var( 'paged' ) ), (int) $wp_query->max_num_pages, fn( $n ) => get_pagenum_link( $n, false ) ) : ''; // phpcs:ignore ?>
	<?php else : ?>
		<div class="empty"><h2><?php echo esc_html( hechuan_t( 'none' ) ); ?></h2><p><?php echo esc_html( hechuan_t( 'nonetip' ) ); ?></p>
		<?php wp_nav_menu( [ 'theme_location' => 'main', 'container' => false, 'menu_class' => 'chips', 'depth' => 1, 'fallback_cb' => false ] ); ?></div>
	<?php endif; ?>
</div>
<?php get_footer();
