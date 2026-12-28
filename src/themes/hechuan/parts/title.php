<?php
/** 文章頁上方：麵包屑和置中標題（不放橫幅，標題長也看得完整） */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap"><?php hechuan_crumbs(); ?></div>
<div class="wrap art-top"><h1><?php echo function_exists( 'hk_keep' ) ? hk_keep( get_the_title() ) : esc_html( get_the_title() ); // phpcs:ignore ?></h1></div>
