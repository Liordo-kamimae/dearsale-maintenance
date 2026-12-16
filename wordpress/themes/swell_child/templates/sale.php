<?php
/**
 * /sales/{public_slug}/
 */
if (!defined('ABSPATH')) {
    exit;
}

$slug = (string) get_query_var('sale_public_slug');
$campaign = $slug ? sale_fetch_campaign_by_public_slug($slug) : null;

sale_render_with_swell(static function () use ($slug, $campaign) {
    if (is_wp_error($campaign)) :
        ?>
  <p class="sale-cal__error"><?php echo esc_html($campaign->get_error_message()); ?></p>
        <?php
        return;
    endif;

    if (!$campaign) :
        status_header(404);
        ?>
  <section class="sale-cal__hero">
    <h1 class="sale-cal__title">セールが見つかりません</h1>
    <p class="sale-cal__muted">スラッグ: <?php echo esc_html($slug); ?></p>
  </section>
  <a class="sale-cal__button sale-cal__button--ghost" href="<?php echo esc_url(home_url('/sale-list/')); ?>">SALE LISTへ</a>
        <?php
        return;
    endif;

    $store_slug = (string) ($campaign['store_slug'] ?? '');
    $store = $store_slug ? sale_fetch_store_by_slug($store_slug) : null;
    if (is_wp_error($store)) {
        $store = null;
    }
    $store_name = (string) ($campaign['store_name'] ?? (is_array($store) ? ($store['name'] ?? '') : ''));
    $title = (string) ($campaign['title'] ?? '');

    $store_arr = is_array($store) ? $store : null;
    $state = sale_detail_state($campaign);
    $series = sale_detail_series($campaign);
    $next = $series['next'];
    $series_name = sale_detail_series_name($campaign);
    $self_id = (string) ($campaign['id'] ?? '');

    sale_render_breadcrumbs([
        ['label' => 'SHOPS', 'url' => home_url('/shops/')],
        ['label' => $store_name !== '' ? $store_name : '店舗', 'url' => $store_slug ? home_url('/shops/' . rawurlencode($store_slug) . '/') : ''],
        ['label' => $title, 'url' => ''],
    ]);

    // 同じストアのほかのセール（このセール自身は除く）
    $store_split = ['active' => [], 'upcoming' => [], 'ended' => []];
    if ($store_slug) {
        $all = sale_fetch_campaigns(null, $store_slug);
        if (!is_wp_error($all) && is_array($all)) {
            $filtered = array_values(array_filter($all, static fn ($row) => (string) ($row['id'] ?? '') !== $self_id));
            $store_split = sale_split_campaigns(sale_filter_public_campaigns($filtered));
        }
    }
    $store_label = $store_name !== '' ? $store_name : 'このストア';

    $render_store_active = static function (array $items, bool $hide_empty) use ($store_label, $store_name, $store_arr): void {
        sale_render_store_open_now($items, $store_name, $store_arr, [
            'title' => $store_label . 'で開催中のほかのセール',
            'lead' => $items
                ? '現在、' . $store_label . 'では、ほかに以下の' . count($items) . '件のセール・キャンペーンを実施中です。'
                : $store_label . 'で、いま実施中のほかのセール・キャンペーンです。',
            'empty_text' => 'このセール以外に、現在実施中のセールはありません。',
            'note' => false,
            'hide_empty' => $hide_empty,
            'sort' => 'end',
        ]);
    };
    $render_store_upcoming = static function (array $items, bool $hide_empty) use ($store_label): void {
        if (!$items && $hide_empty) {
            return;
        }
        ?>
  <section class="sale-cal__sub-section sale-cal__sub-section--upcoming">
    <?php
    sale_render_sub_heading($store_label . 'で近日開催予定のセール', $store_label . 'で、これから始まるセールです。開始日の近い順に並べています。');
    sale_render_campaign_row_list($items, [
        'surface' => 'alt',
        'show_store' => false,
        'show_icon' => false,
        'date' => 'range',
        'count' => 'start',
        'limit' => 10,
        'sort' => 'start',
        'empty_text' => '近日開催予定のセールは、まだ発表されていません。',
    ]);
    ?>
  </section>
        <?php
    };

    sale_render_sale_header($campaign, $store_arr);

    if ($state === 'ended') {
        // 終了したセール: 次回開催・開催中のセールへ先に案内する（会場リンクは出さない）
        if ($next) {
            ?>
  <section class="sale-cal__sub-section sale-cal__sale-next">
            <?php
            sale_render_sub_heading($series_name . 'の次回の開催', 'このセールの次回の開催が掲載されています。');
            sale_render_sale_status_card($next, ['href' => sale_campaign_url($next), 'more' => '詳しく見る']);
            ?>
  </section>
            <?php
        }
    }

    sale_render_sale_intro($campaign);
    sale_render_sale_basic($campaign, $store_arr);
    sale_render_sale_prediction($campaign, $store_arr);
    sale_render_sale_faq($campaign, $store_arr);
    sale_render_sale_jsonld($campaign, $store_arr);

    // 過去の開催履歴: 同名セールがあればそれを優先、なければ同じストアの過去のセール
    $history = $series['past'] ?: sale_sort_campaigns_latest_end($store_split['ended']);
    $history_is_series = (bool) $series['past'];
    ?>
  <section class="sale-cal__sub-section">
    <?php
    sale_render_sub_heading(
        $history_is_series ? $series_name . 'の過去の開催履歴' : $store_label . 'の過去のセール履歴',
        $history_is_series ? $series_name . 'の過去の開催期間です。新しい順に並べています。' : $store_label . 'で過去に行われたセールです。新しい順に並べています。'
    );
    sale_render_row_list($history, [
        'variant' => 'lines',
        'date' => 'compact',
        'count' => 'none',
        'limit' => 5,
        'empty_text' => $store_label . 'の過去のセール情報は、まだありません。',
    ]);
    if (count($history) > 5 && $store_slug !== '') {
        ?>
    <p class="sale-cal__past-more"><a class="sale-cal__text-link" href="<?php echo esc_url(add_query_arg(['store' => $store_slug, 'state' => ['ended'], 'sf' => 1], home_url('/sale-list/'))); ?>">過去のセールをすべて見る &gt;</a></p>
    <?php
    }
    ?>
  </section>
    <?php
    // 開催中・開催予定のセール（状態に関わらず同じ位置。ないときも、ないと案内する）
    $render_store_active($store_split['active'], false);
    $render_store_upcoming($store_split['upcoming'], false);

    $all_raw = sale_fetch_campaigns(null);
    $others = [];
    if (!is_wp_error($all_raw) && is_array($all_raw)) {
        $others = sale_split_campaigns(sale_filter_public_campaigns($all_raw))['active'] ?? [];
        $others = array_values(array_filter($others, static function ($c) use ($store_slug, $self_id) {
            if ($store_slug !== '' && (string) ($c['store_slug'] ?? '') === $store_slug) {
                return false;
            }
            return (string) ($c['id'] ?? '') !== $self_id;
        }));
        usort($others, static function ($a, $b) {
            return strcmp((string) ($a['ends_at'] ?? ''), (string) ($b['ends_at'] ?? ''));
        });
    }
    ?>
  <section class="sale-cal__sub-section">
    <?php
    sale_render_sub_heading('ほかのショップで開催中のセール', 'ほかのショップで、いま開催中のセールです。終了が近い順に並べています。');
    sale_render_other_sale_list($others, [
        'limit' => 5,
        'empty_text' => '現在、ほかのショップで開催中のセールはありません。',
    ]);
    sale_render_more_cta();
    ?>
  </section>
    <?php
    // 最下部：ショップ紹介（[ショップ名]のセール情報は？）
    if ($store_slug !== '' && $store_name !== '') {
        $store_desc = is_array($store_arr) ? trim((string) ($store_arr['description'] ?? '')) : '';
        if ($store_desc === '') {
            $store_desc = $store_name . 'で開催中・開催予定のセールと、過去のセール時期をまとめています。';
        }
        $store_desc .= "\n" . $store_name . 'のセール・キャンペーン情報は、以下のページにまとめていますのでチェックしてみてください！';
        ?>
  <section class="sale-cal__sub-section sale-cal__store-about">
    <?php sale_render_sub_heading($store_name . 'のセール情報は？'); ?>
    <p class="sale-cal__store-about-text"><?php echo nl2br(esc_html($store_desc)); ?></p>
    <?php sale_render_more_cta([
        'url' => home_url('/shops/' . rawurlencode($store_slug) . '/'),
        'label' => $store_name . 'のセール情報はこちら',
    ]); ?>
  </section>
        <?php
    }
    sale_render_notes_box();
});
