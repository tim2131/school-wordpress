<?php defined( 'ABSPATH' ) || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="<?php echo esc_attr( get_theme_mod( 'hechuan_c_navy', '#082C57' ) ); ?>">
<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/icon.svg' ) ); ?>" type="image/svg+xml">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php echo esc_html( hechuan_t( 'skip' ) ); ?></a>
<?php get_template_part( 'parts/head' ); ?>
<main id="main" tabindex="-1">
