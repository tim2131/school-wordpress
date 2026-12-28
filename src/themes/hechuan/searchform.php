<?php defined( 'ABSPATH' ) || exit; $id = wp_unique_id( 's' ); ?>
<form role="search" class="sform" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( hechuan_t( 'search' ) ); ?></label>
	<input id="<?php echo esc_attr( $id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( hechuan_t( 'ph' ) ); ?>" required>
	<button type="submit"><?php echo hechuan_icon( 'search' ); // phpcs:ignore ?><span><?php echo esc_html( hechuan_t( 'search' ) ); ?></span></button>
</form>
