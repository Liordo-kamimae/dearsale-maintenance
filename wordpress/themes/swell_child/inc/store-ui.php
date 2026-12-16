<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 下層ページ（2カラム）用の部品。
 * 見た目は style.css の「Sub page」ブロックの共通クラスで管理する。
 */

/**
 * @return array{date: string, dow: string, time: string}|null
 */
function sale_point_en_parts(string $iso, bool $with_time = true, bool $with_year = false): ?array
{
    if ($iso === '') {
        return null;
    }
    try {
        $dt = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'));
    } catch (Exception $e) {
        return null;
    }
    static $dow = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    return [
        'date' => $dt->format($with_year ? 'Y.m.d' : 'm.d'),
        'dow' => $dow[(int) $dt->format('w')] ?? strtolower($dt->format('D')),
        'time' => $with_time ? $dt->format('H:i') : '',
    ];
}

/**
 * ワイドカード用の日時（日付・曜日・時刻を分けて出力）。
 */
function sale_render_wide_card_point(string $iso, bool $with_time = true, string $fallback = '', bool $with_year = false): void
{
    $parts = sale_point_en_parts($iso, $with_time, $with_year);
    if (!$parts) {
        if ($fallback !== '') {
            echo esc_html($fallback);
        }
        return;
    }
    echo '<span class="sale-cal__wide-card-num">' . esc_html($parts['date']) . '</span>';
    echo ' <span class="sale-cal__wide-card-dow">' . esc_html($parts['dow']) . '</span>';
    if ($parts['time'] !== '') {
        echo ' <span class="sale-cal__wide-card-num">' . esc_html($parts['time']) . '</span>';
    }
}

/**
 * PAST SALE 用 "2026.11.21 fri - 11.30 mon" 形式（英曜日・Jost想定）。
 */
function sale_format_range_compact(array $campaign, bool $with_year = true): string
{
    static $dow = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    $fmt = static function (string $iso, bool $year) use ($dow): string {
        if ($iso === '') {
            return '';
        }
        try {
            $dt = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'));
        } catch (Exception $e) {
            return '';
        }
        $date = $year ? $dt->format('Y.m.d') : $dt->format('m.d');
        return $date . ' ' . ($dow[(int) $dt->format('w')] ?? '');
    };
    $start = $fmt((string) ($campaign['starts_at'] ?? ''), $with_year);
    if (sale_campaign_end_is_estimated($campaign)) {
        return $start !== '' ? $start . ' - 終了日未定' : '終了日未定';
    }
    $end = $fmt((string) ($campaign['ends_at'] ?? ''), false);
    if ($start === '') {
        return $end;
    }
    return $end !== '' ? $start . ' - ' . $end : $start;
}

/**
 * "〜 11.30 sun" 形式（他セクションと同じ英日付）。
 */
function sale_format_until(array $campaign): string
{
    if (sale_campaign_end_is_estimated($campaign)) {
        return '終了日未定';
    }
    $parts = function_exists('sale_ticker_date_parts')
        ? sale_ticker_date_parts((string) ($campaign['ends_at'] ?? ''))
        : null;
    if (!$parts || $parts['date'] === '') {
        return '';
    }
    $label = $parts['date'];
    if ($parts['dow'] !== '') {
        $label .= ' ' . $parts['dow'];
    }
    return '〜 ' . $label;
}

/**
 * 下層の見出し（左寄せ・アイコン付き）＋リード文。
 */
function sale_render_sub_heading(string $title, string $lead = '', array $args = []): void
{
    $tag = ($args['tag'] ?? 'h2') === 'h3' ? 'h3' : 'h2';
    ?>
  <div class="sale-cal__sub-head">
    <<?php echo $tag; // phpcs:ignore ?> class="sale-cal__sub-title"><?php echo esc_html($title); ?></<?php echo $tag; // phpcs:ignore ?>>
    <?php if ($lead !== '') : ?>
      <p class="sale-cal__sub-lead"><?php echo esc_html($lead); ?></p>
    <?php endif; ?>
  </div>
    <?php
}

/**
 * 左カラム最下部の注記コーナー（セール詳細・ショップ詳細）。
 * 文面は ABOUT の NOTES を簡潔にしたもの。利用規約の URL は home_url() から作る。
 */
function sale_render_notes_box(): void
{
    ?>
<aside class="sale-cal__notes-box" aria-label="注記">
  <p>※掲載情報は独自に収集・編集したものであり、正確性や最新性を保証するものではありません。最新かつ正確な情報は各ショップの公式情報をご確認ください。なお、当サイトのご利用にあたっては<a href="<?php echo esc_url(home_url('/terms/')); ?>">利用規約</a>をご確認ください。</p>
</aside>
    <?php
}

/**
 * 下層共通のページ冒頭（店舗ページと同じ H1 / 余白）。
 *
 * @param array{updated_iso?: ?string, fallback_today?: bool, lead_html?: bool, meta?: bool} $args
 */
function sale_render_page_header(string $title, string $lead = '', array $args = []): void
{
    $updated = array_key_exists('updated_iso', $args)
        ? $args['updated_iso']
        : (function_exists('sale_resolve_updated_iso') ? sale_resolve_updated_iso() : null);
    $fallback_today = array_key_exists('fallback_today', $args) ? (bool) $args['fallback_today'] : true;
    $lead_html = !empty($args['lead_html']);
    $show_meta = !array_key_exists('meta', $args) || !empty($args['meta']);
    ?>
<header class="sale-cal__store-top">
  <h1 class="sale-cal__store-h1"><?php echo esc_html($title); ?></h1>
  <?php if ($show_meta) : ?>
    <?php sale_render_h1_meta(is_string($updated) ? $updated : null, [
        'fallback_today' => $fallback_today,
        'pr' => !array_key_exists('pr', $args) || !empty($args['pr']),
    ]); ?>
  <?php endif; ?>
  <?php if ($lead !== '') : ?>
    <p class="sale-cal__page-lead"><?php
        echo $lead_html ? wp_kses_post($lead) : esc_html($lead);
    ?></p>
  <?php endif; ?>
</header>
    <?php
}

/**
 * 店舗ページ冒頭（H1・ストアボックス・自由文）。
 *
 * @param array<int, array<string, mixed>> $campaigns 運用更新日算出用
 */
function sale_render_store_header(array $store, string $free_html = '', array $campaigns = []): void
{
    $name = (string) ($store['name'] ?? '');
    $cat = sale_category_label((string) ($store['category'] ?? ''));
    $desc = trim((string) ($store['description'] ?? ''));
    if ($desc === '') {
        $desc = $name . 'で開催中・開催予定のセールと、過去のセール時期をまとめています。';
    }
    $year = wp_date('Y');
    $updated_iso = sale_ops_updated_iso($store, $campaigns);
    ?>
<header class="sale-cal__store-top">
  <h1 class="sale-cal__store-h1">【<?php echo esc_html($year); ?>年最新】<?php echo esc_html($name); ?>のセールはいつ？開催中・次回予定と過去の時期一覧</h1>
  <?php sale_render_h1_meta($updated_iso, ['fallback_today' => true]); ?>
  <?php if ($free_html !== '') : ?>
    <div class="sale-cal__store-free"><?php echo $free_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
  <?php endif; ?>
</header>
    <?php
}

/**
 * 状態語（＼ 開催中 ／ など）の <span>。文言と色の区分は状態カードと共通。
 *
 * @param array<string, mixed> $campaign
 */
function sale_status_label_html(array $campaign): string
{
    $state = sale_detail_state($campaign);
    $suffix = ['active' => '開催中', 'upcoming' => '近日開催予定', 'ended' => '開催終了'][$state];
    if ($state === 'upcoming' && ($countdown = sale_start_countdown($campaign)) !== '') {
        $suffix = $countdown;
    }
    $bubble = $state === 'active' ? sale_end_bubble($campaign) : null;
    $mod = $state === 'active' && ($bubble['tone'] ?? '') === 'note' ? 'urgent' : $state;
    return '<span class="sale-cal__wide-card-state sale-cal__wide-card-state--' . esc_attr($mod) . '">' . esc_html($suffix) . '</span>';
}

/**
 * 横長セールカード（OPEN NOW / セール詳細の本体）。
 *
 * @param array<string, mixed> $campaign
 * @param array<string, mixed>|null $store
 * @param array{title_tag?: string} $args
 */
function sale_render_wide_campaign_card(array $campaign, ?array $store = null, array $args = []): void
{
    $href = sale_campaign_outbound_url($campaign, $store);
    if (($href === '' || $href === '#') && is_array($store)) {
        $href = sale_outbound_url($store);
    }
    if ($href === '#') {
        $href = '';
    }
    $summary = trim((string) ($campaign['summary'] ?? ''));
    $start_known = sale_time_is_known($campaign, 'starts_time_known');
    $end_estimated = sale_campaign_end_is_estimated($campaign);
    $end_known = sale_time_is_known($campaign, 'ends_time_known');
    $title_tag = ($args['title_tag'] ?? 'h3') === 'h2' ? 'h2' : 'h3';
    ?>
  <article class="sale-cal__wide-card">
    <?php sale_render_end_bubble(sale_end_bubble($campaign)); ?>
    <div class="sale-cal__wide-card-body">
      <div class="sale-cal__wide-card-top">
        <<?php echo $title_tag; // phpcs:ignore ?> class="sale-cal__wide-card-title"><strong><?php echo esc_html((string) ($campaign['title'] ?? '')); ?></strong><br><?php echo sale_status_label_html($campaign); // phpcs:ignore ?></<?php echo $title_tag; // phpcs:ignore ?>>
        <p class="sale-cal__wide-card-dates">
          <span class="sale-cal__wide-card-start"><?php sale_render_wide_card_point((string) ($campaign['starts_at'] ?? ''), $start_known); ?></span>
          <span class="sale-cal__wide-card-end">
            <span class="sale-cal__wide-card-arrow" aria-hidden="true"></span>
            <?php if ($end_estimated) : ?>
              <span class="sale-cal__wide-card-num">終了日未定</span>
            <?php else : ?>
              <?php sale_render_wide_card_point((string) ($campaign['ends_at'] ?? ''), $end_known); ?>
            <?php endif; ?>
          </span>
        </p>
      </div>
      <div class="sale-cal__wide-card-bottom">
        <p class="sale-cal__wide-card-summary"><?php echo $summary !== '' ? sale_format_summary($summary) : esc_html('条件・対象商品は公式サイトでご確認ください。'); ?></p>
        <div class="sale-cal__wide-card-actions">
          <a class="sale-cal__button sale-cal__button--sm sale-cal__button--chevron" href="<?php echo esc_url(sale_campaign_url($campaign)); ?>"><span class="sale-cal__more-cta-label">詳しくはこちら</span><span class="sale-cal__more-cta-chevron" aria-hidden="true">&gt;</span></a>
          <?php if ($href !== '') : ?>
            <a class="sale-cal__button sale-cal__button--sm sale-cal__button--chevron sale-cal__button--external" href="<?php echo esc_url($href); ?>"<?php echo sale_outbound_attrs($href, $store, $campaign); // phpcs:ignore WordPress.Security.EscapeOutput ?>><span class="sale-cal__more-cta-label">公式サイトで確認する</span></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </article>
    <?php
}

/**
 * セール状態カード（タイトル＋状態語・日付・吹き出し）。
 * 開催中=「開催中」/ 開催予定=「近日開催予定」/ 終了=「開催終了」（背景は全面グレー・吹き出しなし）。
 * href を渡すと、カード全体を別ページへのリンクにする。
 *
 * @param array<string, mixed> $campaign
 * @param array{href?: string, more?: string} $args
 */
function sale_render_sale_status_card(array $campaign, array $args = []): void
{
    $state = sale_detail_state($campaign);
    $suffix = ['active' => '開催中', 'upcoming' => '近日開催予定', 'ended' => '開催終了'][$state];
    // 開催予定は、状態語を「開催まであと◯日／◯時間」にする（開始日時が読めないときは「近日開催予定」のまま）
    if ($state === 'upcoming' && ($countdown = sale_start_countdown($campaign)) !== '') {
        $suffix = $countdown;
    }
    $title = (string) ($campaign['title'] ?? '');
    $bubble = $state === 'active' ? sale_end_bubble($campaign) : null;
    $start_known = sale_time_is_known($campaign, 'starts_time_known');
    $end_known = sale_time_is_known($campaign, 'ends_time_known');
    $end_estimated = sale_campaign_end_is_estimated($campaign);
    $href = (string) ($args['href'] ?? '');
    $more = (string) ($args['more'] ?? '');
    if ($href !== '') {
        echo '<a class="sale-cal__sale-card-link" href="' . esc_url($href) . '">';
    }
    ?>
  <article class="sale-cal__wide-card sale-cal__wide-card--sale sale-cal__wide-card--<?php echo esc_attr($state); ?>">
    <?php sale_render_end_bubble($bubble); ?>
    <div class="sale-cal__wide-card-body">
      <div class="sale-cal__wide-card-top">
        <p class="sale-cal__wide-card-title"><strong><?php echo esc_html($title); ?></strong><br><span class="sale-cal__wide-card-state sale-cal__wide-card-state--<?php echo esc_attr($state === 'active' && ($bubble['tone'] ?? '') === 'note' ? 'urgent' : $state); ?>"><?php echo esc_html($suffix); ?></span></p>
        <p class="sale-cal__wide-card-dates">
          <span class="sale-cal__wide-card-start"><?php sale_render_wide_card_point((string) ($campaign['starts_at'] ?? ''), $start_known, '', true); ?></span>
          <span class="sale-cal__wide-card-end">
            <span class="sale-cal__wide-card-arrow" aria-hidden="true"></span>
            <?php if ($end_estimated) : ?>
              <span class="sale-cal__wide-card-num">終了日未定</span>
            <?php else : ?>
              <?php sale_render_wide_card_point((string) ($campaign['ends_at'] ?? ''), $end_known); ?>
            <?php endif; ?>
          </span>
        </p>
      </div>
      <?php if ($more !== '') : ?>
        <p class="sale-cal__wide-card-more"><?php echo esc_html($more); ?> &gt;</p>
      <?php endif; ?>
    </div>
  </article>
    <?php
    if ($href !== '') {
        echo '</a>';
    }
}

/**
 * セール個別ページ冒頭（H1・更新日/PR・状態カード）。
 *
 * @param array<string, mixed> $campaign
 * @param array<string, mixed>|null $store
 */
function sale_render_sale_header(array $campaign, ?array $store = null): void
{
    $store_name = (string) ($campaign['store_name'] ?? (is_array($store) ? ($store['name'] ?? '') : ''));
    $title = (string) ($campaign['title'] ?? '');
    $h1 = sale_detail_h1_title(array_merge($campaign, ['store_name' => $store_name]));
    ?>
<header class="sale-cal__store-top sale-cal__sale-top">
  <h1 class="sale-cal__store-h1"><?php echo esc_html($h1); ?></h1>
  <?php sale_render_h1_meta(sale_ops_updated_iso(is_array($store) ? $store : null, [$campaign]), ['fallback_today' => true]); ?>
</header>
<div class="sale-cal__sale-feature">
  <?php sale_render_sale_status_card($campaign); ?>
</div>
    <?php
}

/**
 * 店舗の開催中セール（横長カード・1件ずつ）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array<string, mixed>|null $store アフィ／公式リンク用
 * @param array{lead?: string, empty_text?: string, note?: bool} $args
 */
function sale_render_store_open_now(array $campaigns, string $store_name, ?array $store = null, array $args = []): void
{
    // 並び順: 既定は新しい順。'sort' => 'end' なら終了が近い順（終了日未定は最後）。
    $items = (($args['sort'] ?? '') === 'end') ? sale_sort_campaigns_soonest_end($campaigns) : sale_sort_campaigns_newest($campaigns);
    $lead = (string) ($args['lead'] ?? ('いま' . $store_name . 'で参加できる、開催中のセールはこちら。'));
    $shop_label = $store_name !== '' ? $store_name : 'このストア';
    $empty = (string) ($args['empty_text'] ?? '現在実施されているセールはありません。');
    $show_note = !array_key_exists('note', $args) || !empty($args['note']);
    if (!$items && !empty($args['hide_empty'])) {
        return;
    }
    ?>
<section class="sale-cal__sub-section">
  <?php sale_render_sub_heading((string) ($args['title'] ?? 'OPEN NOW'), $lead); ?>
  <?php if (!$items) : ?>
    <?php /* UP COMING のセール予定なしと同じ見た目（sale_render_row_list の空表示と同じクラス） */ ?>
    <div class="sale-cal__rows sale-cal__rows--line sale-cal__rows--surface-alt sale-cal__rows--empty"><p><?php echo esc_html($empty); ?></p></div>
  <?php else : ?>
    <div class="sale-cal__wide-list">
      <?php foreach ($items as $c) :
          sale_render_wide_campaign_card($c, $store);
      endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($show_note && $items) : ?>
    <p class="sale-cal__sub-note">※期間・条件は変更される場合があります。最新情報は公式サイトでご確認ください。</p>
  <?php endif; ?>
</section>
    <?php
}

/**
 * 行リスト（UP COMING / 過去セール / OTHER SALE / サイドバー共通）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array{
 *   variant?: string,
 *   date?: string,
 *   count?: string,
 *   show_store?: bool,
 *   show_icon?: bool,
 *   limit?: int,
 *   empty_text?: string
 * } $args
 */
function sale_render_row_list(array $campaigns, array $args = []): void
{
    $variant = preg_replace('/[^a-z]/', '', (string) ($args['variant'] ?? 'box')) ?: 'box';
    $date = (string) ($args['date'] ?? 'compact'); // compact | until
    $count = (string) ($args['count'] ?? 'none'); // start | end | none
    $show_store = !empty($args['show_store']);
    $show_icon = !empty($args['show_icon']);
    $limit = max(1, (int) ($args['limit'] ?? 10));
    $empty = (string) ($args['empty_text'] ?? '該当するセールはありません');
    $items = array_slice($campaigns, 0, $limit);

    $stores_by_slug = [];
    if ($show_icon && function_exists('sale_fetch_stores')) {
        $all = sale_fetch_stores(null);
        if (is_array($all)) {
            foreach ($all as $s) {
                if (!empty($s['slug'])) {
                    $stores_by_slug[(string) $s['slug']] = $s;
                }
            }
        }
    }

    if (!$items) {
        echo '<div class="sale-cal__rows sale-cal__rows--' . esc_attr($variant) . ' sale-cal__rows--empty"><p>' . esc_html($empty) . '</p></div>';
        return;
    }
    ?>
  <ul class="sale-cal__rows sale-cal__rows--<?php echo esc_attr($variant); ?>">
    <?php foreach ($items as $c) :
        $slug = (string) ($c['store_slug'] ?? '');
        $store = $stores_by_slug[$slug] ?? null;
        $initial = is_array($store) ? sale_store_initial($store) : mb_substr((string) ($c['store_name'] ?? '?'), 0, 1);
        $date_text = $date === 'until' ? sale_format_until($c) : sale_format_range_compact($c);
        $count_text = $count === 'start' ? sale_days_until_start_label($c) : ($count === 'end' ? sale_days_until_end_label($c) : '');
        $title = (string) ($c['title'] ?? '');
        if ($show_store && !empty($c['store_name'])) {
            $title = (string) $c['store_name'] . ' / ' . $title;
        }
        ?>
      <li>
        <a class="sale-cal__rows-link" href="<?php echo esc_url(sale_campaign_url($c)); ?>">
          <?php if ($show_icon) : ?>
            <span class="sale-cal__rows-icon" aria-hidden="true">
              <span><?php echo esc_html($initial); ?></span>
            </span>
          <?php endif; ?>
          <span class="sale-cal__rows-title"><?php echo esc_html($title); ?></span>
          <span class="sale-cal__rows-date"><?php echo esc_html($date_text); ?></span>
          <?php if ($count_text !== '') : ?>
            <span class="sale-cal__rows-count"><?php echo esc_html($count_text); ?></span>
          <?php endif; ?>
          <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
    <?php
}

function sale_render_sub_photo(): void
{
    $url = sale_parallax_image_url();
    $style = $url !== '' ? ' style="background-image:url(' . esc_url($url) . ')"' : '';
    echo '<div class="sale-cal__sub-photo" role="presentation"' . $style . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
