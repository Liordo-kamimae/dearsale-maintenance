<?php
/**
 * 下層共通サイドバー
 */
if (!defined('ABSPATH')) {
    exit;
}

$context = null;
$slug = (string) get_query_var('sale_store_slug');
if ($slug === '' && !empty($GLOBALS['sale_serving_store_page'])) {
    $post = get_post();
    if ($post instanceof WP_Post) {
        $slug = (string) $post->post_name;
    }
}
if ($slug === '' && (string) get_query_var('sale_view') === 'sale') {
    $public_slug = (string) get_query_var('sale_public_slug');
    if ($public_slug !== '' && function_exists('sale_fetch_campaign_by_public_slug')) {
        $campaign = sale_fetch_campaign_by_public_slug($public_slug);
        if (is_array($campaign)) {
            $slug = (string) ($campaign['store_slug'] ?? '');
        }
    }
}
if ($slug !== '' && function_exists('sale_fetch_store_by_slug')) {
    $store = sale_fetch_store_by_slug($slug);
    if (is_array($store)) {
        $context = $store;
    }
}

if (function_exists('sale_render_sidebar')) {
    sale_render_sidebar($context);
}
