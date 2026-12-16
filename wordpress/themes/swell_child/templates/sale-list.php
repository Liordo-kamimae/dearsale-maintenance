<?php
/**
 * /sale-list/ — 開催中・開催予定の横断一覧（左フィルタ / 右結果）
 */
if (!defined('ABSPATH')) {
    exit;
}

$category = sale_request_category();
$tags = sale_request_tags();
$campaigns_raw = sale_fetch_campaigns($category === 'all' ? null : $category);
if (is_array($campaigns_raw) && $tags) {
    $stores = sale_fetch_stores(null);
    if (is_array($stores)) {
        $campaigns_raw = sale_filter_campaigns_by_tag($campaigns_raw, $tags, $stores);
    }
}

$search_params = sale_request_search_params();
$search_params['cat'] = $category === 'all' ? '' : $category;
$search_mode = sale_search_has_query($search_params);

$states = $search_params['state'];

sale_render_with_swell(static function () use ($category, $tags, $campaigns_raw, $search_params, $search_mode, $states) {
    sale_render_breadcrumbs([
        ['label' => 'SALE LIST', 'url' => ''],
    ]);
    sale_render_page_header(
        'セール・キャンペーン一覧',
        '気になるショップやセール名から、お目当てのお得な情報を検索できます。開催期間やカテゴリ、タグで絞り込めるので、過去に開催されたセールも含めて、必要な情報をすぐに見つけられます。',
        ['meta' => false]
    );
    ?>
<div class="sale-cal__list-layout">
  <aside class="sale-cal__list-aside" aria-label="絞り込み">
    <?php sale_render_sale_list_filters(home_url('/sale-list/'), $category, $tags, true); ?>
  </aside>

  <div class="sale-cal__list-results">
    <?php if ($search_mode) : ?>
    <?php sale_render_list_search_results($search_params, $tags); ?>
    <?php elseif (is_wp_error($campaigns_raw)) : ?>
    <p class="sale-cal__error"><?php echo esc_html($campaigns_raw->get_error_message()); ?></p>
    <?php else :
        $campaigns = array_values(array_filter(
            sale_filter_public_campaigns(is_array($campaigns_raw) ? $campaigns_raw : []),
            static function ($c) use ($states): bool {
                $st = (string) ($c['schedule_state'] ?? '');
                $st = in_array($st, ['active', 'upcoming'], true) ? $st : 'ended';
                return in_array($st, $states, true);
            }
        ));
        sale_render_unified_list($campaigns, '該当するセールはありません');
        ?>
    <?php endif; ?>
  </div>
</div>
    <?php
});
