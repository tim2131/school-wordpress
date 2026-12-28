<?php
/**
 * Plugin Name: Hechuan Kit 學校網站元件
 * Description: 學校網站常用的 Elementor 元件與功能：輪播、分類公告、圖片卡片、自動相簿（可拖拉排序）、行事曆、師資、聯絡表單、自訂程式碼。使用免費版 Elementor 即可。
 * Version: 1.0.0
 * Author: Tim Tsai
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 * Text Domain: hechuan-kit
 */
defined( 'ABSPATH' ) || exit;

define( 'HK_DIR', plugin_dir_path( __FILE__ ) );
define( 'HK_URL', plugin_dir_url( __FILE__ ) );

require HK_DIR . 'inc/helpers.php';
require HK_DIR . 'inc/content.php';
require HK_DIR . 'inc/albums.php';
require HK_DIR . 'inc/calendar.php';
require HK_DIR . 'inc/forms.php';
require HK_DIR . 'inc/admin.php';
require HK_DIR . 'inc/code.php';
require HK_DIR . 'inc/elementor.php';
