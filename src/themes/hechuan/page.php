<?php
get_header();
while ( have_posts() ) :
	the_post();
	if ( ! is_front_page() ) {
		get_template_part( 'parts/banner' );
	} else {
		echo '<h1 class="sr">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
	}
	$built = 'builder' === get_post_meta( get_the_ID(), '_elementor_edit_mode', true );
	echo $built ? '<div class="built">' : '<div class="wrap prose">';
	the_content();
	echo '</div>';
endwhile;
get_footer();
