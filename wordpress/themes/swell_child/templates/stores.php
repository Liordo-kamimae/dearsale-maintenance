<?php
/**
 * /shops/ — store directory
 */
if (!defined('ABSPATH')) {
    exit;
}

$category = sale_request_category();
$tags = sale_request_tags();
$stores = sale_fetch_stores($category === 'all' ? null : $category);
if (is_array($stores)) {
    $stores = sale_filter_stores_by_tag($stores, $tags);
    $stores = sale_filter_stores_by_name($stores, sale_request_shop_query());
}
sale_render_with_swell(static function () use ($category, $tags, $stores) {
    sale_render_breadcrumbs([
        ['label' => 'SHOPS', 'url' => ''],
    ]);
    sale_render_page_header(
        'ショップを探す',
        'ショップ名やカテゴリ、タグから気になるショップを検索できます。ショップごとのページでは、開催中・開催予定のセールや過去の開催履歴もまとめてチェックできます。',
        ['meta' => false]
    );

    $items = [];
    if (is_array($stores)) {
        $items = function_exists('sale_sort_stores_by_name') ? sale_sort_stores_by_name($stores) : $stores;
    }
    ?>
<div class="sale-cal__list-layout">
  <aside class="sale-cal__list-aside" aria-label="絞り込み">
    <?php sale_render_sale_list_filters(home_url('/shops/'), $category, $tags, false, true); ?>
  </aside>

  <div class="sale-cal__list-results">
    <?php if (is_wp_error($stores)) : ?>
  <p class="sale-cal__error"><?php echo esc_html($stores->get_error_message()); ?></p>
    <?php elseif (!$items) : ?>
  <p class="sale-cal__empty">店舗がありません。</p>
    <?php else : ?>
  <section class="sale-cal__sub-section">
    <?php sale_render_store_rows($items); ?>
  </section>
    <?php endif; ?>
  </div>
</div>
    <?php
});
