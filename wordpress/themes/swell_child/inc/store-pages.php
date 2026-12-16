<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 店舗詳細は templates/store.php。
 * 固定ページ（/shops/{slug}/）があれば概要文（excerpt / 本文）だけ参照する。
 *
 * 旧ショートコード（cta / hub / faq 等）は固定ページ本文に残っていることがあるが、
 * テンプレ側で strip するため描画されない。生テキスト防止のため空登録する。
 */

const SALE_STORE_PAGE_SEED_VERSION = '1';

/** @var list<string> */
const SALE_LEGACY_STORE_SHORTCODES = [
    'sale_store_cta',
    'sale_store_next',
    'sale_store_schedule',
    'sale_store_links',
    'sale_store_hub',
    'sale_store_faq',
];

add_action('init', static function (): void {
    foreach (SALE_LEGACY_STORE_SHORTCODES as $tag) {
        add_shortcode($tag, '__return_empty_string');
    }
}, 20);

add_action('init', 'sale_maybe_seed_sample_store_page', 40);

function sale_store_wp_page(string $slug): ?WP_Post
{
    if ($slug === '') {
        return null;
    }
    $page = get_page_by_path('shops/' . $slug);
    if ($page instanceof WP_Post && $page->post_status === 'publish') {
        return $page;
    }
    return null;
}

/**
 * 店舗URLは常に templates/store.php。
 * 固定ページがあれば概要文参照用にグローバルへ載せる。
 */
add_filter('template_include', static function (string $template): string {
    if ((string) get_query_var('sale_view') !== 'store') {
        return $template;
    }

    $slug = (string) get_query_var('sale_store_slug');
    $page = sale_store_wp_page($slug);
    if ($page) {
        $GLOBALS['sale_serving_store_page'] = true;
        $GLOBALS['sale_store_wp_page'] = $page;
    }

    $store_template = get_stylesheet_directory() . '/templates/store.php';
    return file_exists($store_template) ? $store_template : $template;
}, 30);

/**
 * 主要固定ページは店舗ページと同じテンプレ枠（余白・H1）。
 * /shops/{slug}/ など sale_view 付きURLでは上書きしない。
 */
add_filter('template_include', static function (string $template): string {
    if ((string) get_query_var('sale_view') !== '') {
        return $template;
    }

    $map = [
        'sale-list' => 'sale-list.php',
        'shops' => 'stores.php',
        'about' => 'about.php',
        'privacy' => 'privacy.php',
        'terms' => 'terms.php',
        'contact' => 'contact.php',
    ];

    foreach ($map as $slug => $file) {
        if (!is_page($slug)) {
            continue;
        }
        $custom = get_stylesheet_directory() . '/templates/' . $file;
        return file_exists($custom) ? $custom : $template;
    }

    return $template;
}, 30);

function sale_maybe_seed_sample_store_page(): void
{
    if (get_option('sale_store_page_seed_version') === SALE_STORE_PAGE_SEED_VERSION) {
        return;
    }
    if (get_transient('sale_store_page_seeding')) {
        return;
    }
    set_transient('sale_store_page_seeding', 1, 60);

    sale_seed_sample_store_page('rakuten');
    update_option('sale_store_page_seed_version', SALE_STORE_PAGE_SEED_VERSION);
    delete_transient('sale_store_page_seeding');
}

/**
 * 店舗固定ページのサンプル（親: shops）。既存があれば触らない。
 * 表示は templates/store.php。本文は SEO／管理用の控え程度。
 */
function sale_seed_sample_store_page(string $slug = 'rakuten'): ?int
{
    $parent = get_page_by_path('shops');
    if (!$parent) {
        return null;
    }

    $existing = get_page_by_path('shops/' . $slug);
    if ($existing) {
        return (int) $existing->ID;
    }

    $store = function_exists('sale_fetch_store_by_slug') ? sale_fetch_store_by_slug($slug) : null;
    $name = is_array($store) && !empty($store['name']) ? (string) $store['name'] : $slug;
    $desc = is_array($store) ? trim((string) ($store['description'] ?? '')) : '';
    if ($desc === '') {
        $desc = "{$name}の開催中・次回・最近のセール期間をまとめています。商品価格の比較は行いません。";
    }

    $title = "{$name}のセールはいつ？";
    $id = wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => $slug,
        'post_parent' => (int) $parent->ID,
        'post_content' => '',
        'post_excerpt' => $desc,
    ], true);

    return is_wp_error($id) ? null : (int) $id;
}
