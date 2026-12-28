<?php
/** 內頁上方：麵包屑、置中標題（第一個字亮藍色）、方塊頁籤 */
defined( 'ABSPATH' ) || exit;
$title = $args['title'] ?? get_the_title();
?>
<div class="wrap"><?php hechuan_crumbs(); ?></div>
<div class="wrap pt"><h1><?php echo chengyuan_title( $title ); // phpcs:ignore ?></h1></div>
<?php echo hechuan_section_nav(); // phpcs:ignore
