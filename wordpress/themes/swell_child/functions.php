<?php
/**
 * SWELL CHILD + セールカレンダー表示
 *
 * 子テーマの functions.php は親より先に読まれる点に注意。
 */

if (!defined('ABSPATH')) {
    exit;
}

define('SALE_CHILD_VERSION', '0.9.175');

$sale_inc = get_stylesheet_directory() . '/inc';
require_once $sale_inc . '/helpers.php';
require_once $sale_inc . '/chrome.php';
require_once $sale_inc . '/ui.php';
require_once $sale_inc . '/store-ui.php';
require_once $sale_inc . '/sale-detail.php';
require_once $sale_inc . '/browse.php';
require_once $sale_inc . '/notes.php';
require_once $sale_inc . '/supabase.php';
require_once $sale_inc . '/settings.php';
require_once $sale_inc . '/shortcodes.php';
require_once $sale_inc . '/pages.php';
require_once $sale_inc . '/store-pages.php';
require_once $sale_inc . '/info.php';
require_once $sale_inc . '/routes.php';
require_once $sale_inc . '/seo.php';
require_once $sale_inc . '/analytics.php';
require_once $sale_inc . '/adsense.php';

add_action('after_setup_theme', function () {
    // 親依存の初期化が必要ならここに
}, 11);

add_action('wp_enqueue_scripts', function () {
    $style = get_stylesheet_directory() . '/style.css';
    $timestamp = file_exists($style) ? (string) filemtime($style) : SALE_CHILD_VERSION;
    wp_enqueue_style(
        'sale_fonts',
        'https://fonts.googleapis.com/css2?family=Jost:ital,wght@0,500;0,600;0,700;1,500;1,600;1,700&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap',
        [],
        null
    );
    wp_enqueue_style('child_style', get_stylesheet_directory_uri() . '/style.css', ['sale_fonts'], $timestamp);
}, 11);

add_filter('wp_resource_hints', static function (array $urls, string $relation): array {
    if ($relation === 'preconnect') {
        $urls[] = 'https://fonts.googleapis.com';
        $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin'];
    }
    return $urls;
}, 10, 2);

add_action('wp_head', function () {
    if (function_exists('sale_is_noindex') && sale_is_noindex()) {
        echo "<meta name=\"robots\" content=\"noindex,nofollow\" />\n";
    }
}, 1);

add_action('after_switch_theme', function () {
    flush_rewrite_rules();
});
