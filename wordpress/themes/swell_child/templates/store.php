<?php
/**
 * /shops/{slug}/ — store detail (mock layout)
 */
if (!defined('ABSPATH')) {
    exit;
}

$slug = (string) get_query_var('sale_store_slug');
$store = $slug ? sale_fetch_store_by_slug($slug) : null;

sale_render_with_swell(static function () use ($slug, $store) {
    if (is_wp_error($store)) :
        ?>
  <p class="sale-cal__error"><?php echo esc_html($store->get_error_message()); ?></p>
        <?php
        return;
    endif;

    if (!$store) :
        status_header(404);
        ?>
  <section class="sale-cal__hero">
    <h1 class="sale-cal__title">店舗が見つかりません</h1>
    <p class="sale-cal__muted">スラッグ: <?php echo esc_html($slug); ?></p>
  </section>
  <a class="sale-cal__button sale-cal__button--ghost" href="<?php echo esc_url(home_url('/shops/')); ?>">店舗一覧へ</a>
        <?php
        return;
    endif;

    $name = (string) ($store['name'] ?? '');
    sale_render_breadcrumbs([
        ['label' => 'SHOPS', 'url' => home_url('/shops/')],
        ['label' => $name, 'url' => ''],
    ]);

    $page = $GLOBALS['sale_store_wp_page'] ?? (function_exists('sale_store_wp_page') ? sale_store_wp_page($slug) : null);
    $free_html = '';
    $store_desc = trim((string) ($store['description'] ?? ''));
    if ($page instanceof WP_Post) {
        // 固定ページの抜粋は meta description 専用（inc/seo.php）。ここには出さない。
        $body = (string) preg_replace('/\[sale_[^\]]*\]/', '', (string) $page->post_content);
        // 旧シードの H1 / lead はテンプレ側ヘッダーと二重になるので落とす
        $body = (string) preg_replace('#<!--\s*wp:heading\b.*?-->.*?<!--\s*/wp:heading\s*-->#is', '', $body);
        $body = (string) preg_replace('#<h1\b[^>]*>.*?</h1>#is', '', $body);
        $body = (string) preg_replace('#<!--\s*wp:paragraph\b[^>]*sale-cal__lead[^>]*-->.*?<!--\s*/wp:paragraph\s*-->#is', '', $body);
        $body = (string) preg_replace('#<p\b[^>]*\bsale-cal__lead\b[^>]*>.*?</p>#is', '', $body);
        $body = trim($body);
        $body_text = trim(wp_strip_all_tags($body));
        if ($body_text !== '' && $body_text !== $store_desc) {
            $free_html = apply_filters('the_content', $body);
        }
    }
    // 未設定時はレイアウト確認用ダミー（本番用文は WP 固定ページの抜粋／本文へ）
    if ($free_html === '' && $store_desc !== '') {
        // ショップ紹介（stores.description）をそのまま出す。セール詳細ページ最下部の「〜のセール情報は？」と同じ文
        $free_html = wpautop(esc_html(
            $store_desc . "\n\n"
            . 'このページでは' . $name . 'で現在開催中のセールから、これから始まるセールまでまとめてチェックできます。'
            . '過去のセール履歴も見ることができますので是非最後までご覧ください。'
        ));
    }
    if ($free_html === '') {
        $free_html = wpautop(esc_html(
            $name . 'のセールは、大型キャンペーンから季節のタイムセールまで通年で発表されます。'
            . 'このページでは開催中・近日開始・過去の時期をまとめて確認できます。'
            . "\n\n"
            . '期間や対象商品は変更されることがあるため、参加前に公式の案内もあわせてご確認ください。'
            . '価格比較や最安値の保証は行っていません。'
        ));
    }

    $campaigns_raw = sale_fetch_campaigns(null, $slug);
    if (is_wp_error($campaigns_raw)) :
        sale_render_store_header($store, $free_html);
        ?>
    <p class="sale-cal__error"><?php echo esc_html($campaigns_raw->get_error_message()); ?></p>
        <?php
        return;
    endif;

    $campaigns = sale_filter_public_campaigns(is_array($campaigns_raw) ? $campaigns_raw : []);
    $split = sale_split_campaigns($campaigns);

    sale_render_store_header($store, $free_html, $campaigns);

    sale_render_store_open_now($split['active'], $name, $store);
    ?>
  <section class="sale-cal__sub-section sale-cal__sub-section--upcoming sale-cal__upcoming-panel">
    <?php
    sale_render_sub_heading('UP COMING', $name . 'でこれから始まる予定のセールを先取りでご案内。');
    sale_render_campaign_row_list($split['upcoming'], [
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

  <section class="sale-cal__sub-section sale-cal__upcoming-panel sale-cal__past-panel">
    <?php
    sale_render_sub_heading('PAST SALE', $name . 'で過去に開催されたセールの一覧です。買い時の参考にどうぞ。');
    // UP COMING／トップと同じ行リスト（左：セール名、右：開始日・終了日の2行）
    sale_render_campaign_row_list(sale_sort_campaigns_latest_end($split['ended']), [
        'surface' => 'alt',
        'show_store' => false,
        'show_icon' => false,
        'date' => 'range',
        'count' => 'none',
        'limit' => 5,
        'empty_text' => '過去のセール情報はまだありません',
    ]);
    if (count($split['ended']) > 5 && $slug !== '') {
        ?>
    <p class="sale-cal__past-more"><a class="sale-cal__text-link" href="<?php echo esc_url(add_query_arg(['store' => $slug, 'state' => ['ended'], 'sf' => 1], home_url('/sale-list/'))); ?>">過去のセールをすべて見る &gt;</a></p>
    <?php
    }
    ?>
  </section>
    <?php
    $all_raw = sale_fetch_campaigns(null);
    $others = [];
    if (!is_wp_error($all_raw) && is_array($all_raw)) {
        $others = sale_split_campaigns(sale_filter_public_campaigns($all_raw))['active'] ?? [];
        $others = array_values(array_filter($others, static function ($c) use ($slug) {
            return (string) ($c['store_slug'] ?? '') !== $slug;
        }));
        usort($others, static function ($a, $b) {
            return strcmp((string) ($a['ends_at'] ?? ''), (string) ($b['ends_at'] ?? ''));
        });
    }
    ?>
  <section class="sale-cal__sub-section">
    <?php
    sale_render_sub_heading('OTHER SALE', $name . '以外で行われている、開催中の注目セールはこちら。');
    sale_render_other_sale_list($others, [
        'limit' => 5,
        'empty_text' => 'ほかのストアで開催中のセールはありません',
    ]);
    sale_render_more_cta();
    ?>
  </section>
    <?php
    sale_render_notes_box();
});
