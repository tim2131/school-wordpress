<?php
get_header();
while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$cat   = function_exists( 'hk_main_cat' ) ? hk_main_cat( $id ) : null;
	$due   = (string) get_post_meta( $id, 'hk_deadline', true );
	$files = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'hk_files', true ) ) ) );
	$album = $cat && 'album' === $cat->slug;
	get_template_part( 'parts/title' );
	?>
	<article class="wrap art<?php echo $album ? ' art-album' : ''; ?>">
		<div class="art-meta">
			<span class="tagx"><?php echo hechuan_icon( 'date' ); // phpcs:ignore ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( function_exists( 'hk_date' ) ? hk_date( $id, true ) : get_the_date() ); ?></time></span>
			<?php if ( $cat ) : ?><a class="tagx" href="<?php echo esc_url( hk_cat_url( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
			<?php foreach ( (array) get_the_tags() as $t ) : if ( $t ) : ?><span class="tagx soft"><?php echo esc_html( $t->name ); ?></span><?php endif; endforeach; ?>
			<?php if ( $due ) : ?><span class="tagx due"><?php echo esc_html( hechuan_t( 'due' ) . ' ' . hk_ymd( $due ) ); ?></span><?php endif; ?>
		</div>
		<div class="prose"><?php the_content(); ?></div>
		<?php if ( $files ) : ?>
		<section class="files"><h2><?php echo esc_html( hechuan_t( 'files' ) ); ?></h2><ul>
			<?php foreach ( $files as $f ) : [ $n, $u ] = array_pad( array_map( 'trim', explode( '|', $f, 2 ) ), 2, '' ); ?>
			<li><a href="<?php echo esc_url( $u ); ?>" download><?php echo hechuan_icon( 'file' ); // phpcs:ignore ?><?php echo esc_html( $n ); ?></a></li>
			<?php endforeach; ?></ul></section>
		<?php endif; ?>
		<nav class="art-nav" aria-label="<?php echo esc_attr( hechuan_is_en() ? 'More posts' : '其他文章' ); ?>">
			<?php $p = get_previous_post( true ); $n = get_next_post( true ); ?>
			<?php if ( $n ) : ?><a class="p" href="<?php echo esc_url( get_permalink( $n ) ); ?>"><small><?php echo hechuan_icon( 'left' ) . esc_html( hechuan_t( 'prev' ) ); // phpcs:ignore ?></small><?php echo hk_keep( get_the_title( $n ) ); // phpcs:ignore ?></a><?php endif; ?>
			<?php if ( $p ) : ?><a class="n" href="<?php echo esc_url( get_permalink( $p ) ); ?>"><small><?php echo esc_html( hechuan_t( 'next' ) ) . hechuan_icon( 'right' ); // phpcs:ignore ?></small><?php echo hk_keep( get_the_title( $p ) ); // phpcs:ignore ?></a><?php endif; ?>
		</nav>
		<?php if ( $cat ) : ?><p class="center"><a class="btn line" href="<?php echo esc_url( hk_cat_url( $cat ) ); ?>"><?php echo esc_html( hechuan_t( 'back' ) ); ?></a></p><?php endif; ?>
	</article>
	<?php
endwhile;
get_footer();
