<?php
/** 內頁上方：校園照片橫幅、置中大標、麵包屑、同類頁籤 */
defined( 'ABSPATH' ) || exit;
$title = $args['title'] ?? get_the_title();
?>
<div class="page-top" style="--bn:url('<?php echo esc_url( hechuan_banner() ); ?>')"><div class="wrap"><h1><?php echo function_exists( 'hk_keep' ) ? hk_keep( $title ) : esc_html( $title ); // phpcs:ignore ?></h1></div></div>
<div class="wrap"><?php hechuan_crumbs(); ?></div>
<?php echo hechuan_section_nav(); // phpcs:ignore
