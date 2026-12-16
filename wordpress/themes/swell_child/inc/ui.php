<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * カテゴリ英語ラベル（SHOP LIST など）。
 *
 * @return array<string, string>
 */
function sale_category_labels_en(): array
{
    return [
        'general_ec' => 'MALL',
        'fashion' => 'FASHION',
        'cosmetics' => 'BEAUTY',
        'interior' => 'INTERIOR',
        'goods' => 'GOODS',
        'drugstore' => 'DRUGSTORE',
        'electronics' => 'ELECTRONICS',
        'sports' => 'OUTDOOR',
    ];
}

function sale_category_label_en(?string $key): string
{
    $key = (string) $key;
    $map = sale_category_labels_en();
    return $map[$key] ?? strtoupper($key);
}

/**
 * VIEW ALL SALES など共通の青CTA（文言中央・「>」右固定）。
 *
 * @param array{url?: string, label?: string, class?: string, external?: bool, store?: array<string, mixed>|null, campaign?: array<string, mixed>|null} $args
 */
function sale_render_more_cta(array $args = []): void
{
    $url = (string) ($args['url'] ?? home_url('/sale-list/'));
    $label = trim((string) ($args['label'] ?? 'VIEW ALL SALES'));
    $label = rtrim($label, " \t>");
    $class = trim('sale-cal__more-cta ' . (string) ($args['class'] ?? ''));
    $ext = !empty($args['external']) ? sale_outbound_attrs($url, is_array($args['store'] ?? null) ? $args['store'] : null, is_array($args['campaign'] ?? null) ? $args['campaign'] : null) : '';
    ?>
  <p class="<?php echo esc_attr($class); ?>">
    <a class="sale-cal__button<?php echo !empty($args['external']) ? ' sale-cal__button--external' : ''; ?>" href="<?php echo esc_url($url); ?>"<?php echo $ext; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
      <span class="sale-cal__more-cta-label"><?php echo esc_html($label); ?></span>
      <span class="sale-cal__more-cta-chevron" aria-hidden="true">&gt;</span>
    </a>
  </p>
    <?php
}

/**
 * 開催中キャンペーンを新しい順（published_at → starts_at）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @return array<int, array<string, mixed>>
 */
function sale_sort_campaigns_newest(array $campaigns): array
{
    usort($campaigns, static function ($a, $b) {
        $ak = (string) ($a['published_at'] ?? '');
        $bk = (string) ($b['published_at'] ?? '');
        if ($ak !== '' && $bk !== '' && $ak !== $bk) {
            return strcmp($bk, $ak);
        }
        $as = (string) ($a['starts_at'] ?? '');
        $bs = (string) ($b['starts_at'] ?? '');
        return strcmp($bs, $as);
    });
    return $campaigns;
}

/**
 * 終了が新しい順（PAST SALE など）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @return array<int, array<string, mixed>>
 */
function sale_sort_campaigns_latest_end(array $campaigns): array
{
    usort($campaigns, static function ($a, $b) {
        $ak = (string) ($a['ends_at'] ?? $a['starts_at'] ?? '');
        $bk = (string) ($b['ends_at'] ?? $b['starts_at'] ?? '');
        return strcmp($bk, $ak);
    });
    return $campaigns;
}

/**
 * 開始が近い順。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @return array<int, array<string, mixed>>
 */
function sale_sort_campaigns_soonest_start(array $campaigns): array
{
    usort($campaigns, static function ($a, $b) {
        return strcmp((string) ($a['starts_at'] ?? ''), (string) ($b['starts_at'] ?? ''));
    });
    return $campaigns;
}

/**
 * 終了が近い順（期限が迫っているものが先頭）。ends_at 無しは末尾。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @return array<int, array<string, mixed>>
 */
function sale_sort_campaigns_soonest_end(array $campaigns): array
{
    usort($campaigns, static function ($a, $b) {
        $ak = (string) ($a['ends_at'] ?? '');
        $bk = (string) ($b['ends_at'] ?? '');
        if ($ak === '' && $bk === '') {
            return 0;
        }
        if ($ak === '') {
            return 1;
        }
        if ($bk === '') {
            return -1;
        }
        return strcmp($ak, $bk);
    });
    return $campaigns;
}

/**
 * 終了吹き出し。残りは「暦日」で数える（今日11/27・終了11/29 → 2日）。
 * 終了日当日は時間表示。7日超または終了日未定は null。
 *
 * @return array{tone: string, line1: string, line2: string}|null
 */
function sale_end_bubble(array $campaign): ?array
{
    if (function_exists('sale_campaign_end_is_estimated') && sale_campaign_end_is_estimated($campaign)) {
        return null;
    }
    $ends = (string) ($campaign['ends_at'] ?? '');
    if ($ends === '') {
        return null;
    }
    try {
        $tz = new DateTimeZone('Asia/Tokyo');
        $now = new DateTimeImmutable('now', $tz);
        $end = (new DateTimeImmutable($ends))->setTimezone($tz);
    } catch (Exception $e) {
        return null;
    }
    if ($end <= $now) {
        return null;
    }

    $today = $now->setTime(0, 0);
    $endDay = $end->setTime(0, 0);
    $days = (int) $today->diff($endDay)->format('%a');

    // 終了日当日（暦日0）。終了時刻が空なら時間は出さず「本日が最終日」
    if ($days === 0 && function_exists('sale_time_is_known') && !sale_time_is_known($campaign, 'ends_time_known')) {
        return [
            'tone' => 'note',
            'line1' => '本日が',
            'line2' => '最終日',
        ];
    }
    // 終了日当日（暦日0）→ 残り時間
    if ($days === 0) {
        $hours = max(1, (int) ceil(($end->getTimestamp() - $now->getTimestamp()) / HOUR_IN_SECONDS));
        return [
            'tone' => 'note',
            'line1' => '終了まで',
            'line2' => $hours . '時間',
        ];
    }
    if ($days <= 2) {
        return [
            'tone' => 'accent',
            'line1' => '終了まで',
            'line2' => $days . '日',
        ];
    }
    if ($days <= 7) {
        return [
            'tone' => 'soft',
            'line1' => '終了まで',
            'line2' => $days . '日',
        ];
    }
    return null;
}

/**
 * 開始／終了までの暦日差（JST・当日は0）。
 */
function sale_calendar_days_until(string $iso): ?int
{
    if ($iso === '') {
        return null;
    }
    try {
        $tz = new DateTimeZone('Asia/Tokyo');
        $now = new DateTimeImmutable('now', $tz);
        $target = (new DateTimeImmutable($iso))->setTimezone($tz);
        if ($target <= $now) {
            return null;
        }
        $today = $now->setTime(0, 0);
        $day = $target->setTime(0, 0);
        return (int) $today->diff($day)->format('%a');
    } catch (Exception $e) {
        return null;
    }
}

/**
 * 開始までの「あと◯日」。
 */
function sale_days_until_start_label(array $campaign): string
{
    $starts = (string) ($campaign['starts_at'] ?? '');
    $days = sale_calendar_days_until($starts);
    if ($days === null) {
        return $starts === '' ? '' : '開始済み';
    }
    if ($days === 0) {
        return '本日開始';
    }
    return 'あと' . $days . '日';
}

/**
 * 終了までの「あと◯日で終了／あと◯時間で終了」。
 */
function sale_days_until_end_label(array $campaign): string
{
    if (function_exists('sale_campaign_end_is_estimated') && sale_campaign_end_is_estimated($campaign)) {
        return '終了日未定';
    }
    $ends = (string) ($campaign['ends_at'] ?? '');
    if ($ends === '') {
        return '';
    }
    try {
        $tz = new DateTimeZone('Asia/Tokyo');
        $now = new DateTimeImmutable('now', $tz);
        $end = (new DateTimeImmutable($ends))->setTimezone($tz);
    } catch (Exception $e) {
        return '';
    }
    if ($end <= $now) {
        return '終了済み';
    }
    $days = sale_calendar_days_until($ends);
    if ($days === null) {
        return '終了済み';
    }
    if ($days === 0) {
        $hours = max(1, (int) ceil(($end->getTimestamp() - $now->getTimestamp()) / HOUR_IN_SECONDS));
        return 'あと' . $hours . '時間で終了';
    }
    return 'あと' . $days . '日で終了';
}

/**
 * サイドバー用：締切3日前〜の「＼あと◯日／」。24時間以内は urgent（赤）。
 *
 * @return array{tone: string, label: string}|null
 */
function sale_side_end_urgency(array $campaign): ?array
{
    if (function_exists('sale_campaign_end_is_estimated') && sale_campaign_end_is_estimated($campaign)) {
        return null;
    }
    $ends = (string) ($campaign['ends_at'] ?? '');
    if ($ends === '') {
        return null;
    }
    try {
        $tz = new DateTimeZone('Asia/Tokyo');
        $now = new DateTimeImmutable('now', $tz);
        $end = (new DateTimeImmutable($ends))->setTimezone($tz);
    } catch (Exception $e) {
        return null;
    }
    $secs = $end->getTimestamp() - $now->getTimestamp();
    if ($secs <= 0) {
        return null;
    }
    // 24時間以内 → 赤・時間表記
    if ($secs <= DAY_IN_SECONDS) {
        $hours = max(1, (int) ceil($secs / HOUR_IN_SECONDS));
        return [
            'tone' => 'urgent',
            'label' => '→あと' . $hours . '時間で終了',
        ];
    }
    $days = sale_calendar_days_until($ends);
    if ($days === null || $days < 1 || $days > 3) {
        return null;
    }
    // 3日前〜（24時間超）→ 通常色・日表記
    return [
        'tone' => 'soon',
        'label' => '→あと' . $days . '日で終了',
    ];
}

function sale_render_end_bubble(?array $bubble): void
{
    if (!$bubble) {
        return;
    }
    $tone = preg_replace('/[^a-z]/', '', (string) ($bubble['tone'] ?? 'soft')) ?: 'soft';
    ?>
  <span class="sale-cal__bubble sale-cal__bubble--<?php echo esc_attr($tone); ?>">
    <span class="sale-cal__bubble-line"><?php echo esc_html((string) $bubble['line1']); ?></span>
    <span class="sale-cal__bubble-line sale-cal__bubble-line--em"><?php echo esc_html((string) $bubble['line2']); ?></span>
  </span>
    <?php
}

/**
 * OPEN NOW カード群。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array{limit?: int, empty_text?: string, show_store?: bool, class?: string} $args
 */
function sale_render_open_now(array $campaigns, array $args = []): void
{
    $limit = (int) ($args['limit'] ?? 4);
    $empty = (string) ($args['empty_text'] ?? '現在実施されているセールはありません。');
    $show_store = !empty($args['show_store']);
    $class = trim('sale-cal__open-now ' . (string) ($args['class'] ?? ''));
    $items = array_slice(sale_sort_campaigns_soonest_end($campaigns), 0, max(1, $limit));
    ?>
<section class="<?php echo esc_attr($class); ?>">
  <?php sale_render_section_heading('OPEN NOW', ['lead' => (string) ($args['lead'] ?? '')]); ?>
  <?php if (!$campaigns) : ?>
    <div class="sale-cal__open-now-empty">
      <p><?php echo esc_html($empty); ?></p>
    </div>
  <?php else : ?>
    <ul class="sale-cal__open-now-grid">
      <?php foreach ($items as $c) :
          $bubble = sale_end_bubble($c);
          $href = sale_campaign_url($c);
          $store = (string) ($c['store_name'] ?? '');
          $title = (string) ($c['title'] ?? '');
          ?>
        <li class="sale-cal__open-card">
          <?php sale_render_end_bubble($bubble); ?>
          <a class="sale-cal__open-card-link" href="<?php echo esc_url($href); ?>">
            <span class="sale-cal__open-card-top">
              <span class="sale-cal__open-card-title"><?php echo esc_html($title); ?></span>
              <span class="sale-cal__open-card-range"><?php $until = sale_format_until($c); echo esc_html($until !== '' ? '［' . str_replace('〜 ', '〜', $until) . '］' : ''); ?></span>
            </span>
            <?php if ($show_store && $store !== '') : ?>
              <span class="sale-cal__open-card-store"><?php echo esc_html($store); ?></span>
            <?php else : ?>
              <span class="sale-cal__open-card-store">VIEW SALE</span>
            <?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
    <?php
}

/**
 * キャンペーン行リスト（トップ UP COMING 正本）。
 *
 * surface: white = 白箱 / alt = ベージュ角丸 / page = ページ背景＋区切り線
 * date: range = 開始-終了英日付 / until = 〜 XX.XX sun
 * count: start | end | none
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array{
 *   surface?: string,
 *   show_store?: bool,
 *   show_icon?: bool,
 *   date?: string,
 *   count?: string,
 *   limit?: int,
 *   empty_text?: string,
 *   sort?: string,
 *   class?: string
 * } $args
 */
function sale_render_campaign_row_list(array $campaigns, array $args = []): void
{
    $surface = (string) ($args['surface'] ?? 'page');
    if (!in_array($surface, ['white', 'alt', 'page'], true)) {
        $surface = 'page';
    }
    $show_store = array_key_exists('show_store', $args) ? (bool) $args['show_store'] : true;
    $show_icon = array_key_exists('show_icon', $args) ? (bool) $args['show_icon'] : true;
    $date_mode = (string) ($args['date'] ?? 'range'); // range | until
    $count_mode = (string) ($args['count'] ?? 'none'); // start | end | none
    $limit = max(1, (int) ($args['limit'] ?? 10));
    $empty = (string) ($args['empty_text'] ?? '該当するセールはありません');
    $sort = (string) ($args['sort'] ?? '');
    $extra_class = trim((string) ($args['class'] ?? ''));
    $link_mode = (string) ($args['link'] ?? 'internal'); // internal | outbound
    $fixed_store = isset($args['store']) && is_array($args['store']) ? $args['store'] : null;

    $items = $campaigns;
    if ($sort === 'start') {
        $items = sale_sort_campaigns_soonest_start($items);
    } elseif ($sort === 'end') {
        $items = sale_sort_campaigns_soonest_end($items);
    } elseif ($sort === 'newest') {
        $items = sale_sort_campaigns_newest($items);
    }
    $items = array_slice($items, 0, $limit);

    $stores_by_slug = [];
    $need_stores = $show_icon || ($link_mode === 'outbound' && $fixed_store === null);
    if ($need_stores && function_exists('sale_fetch_stores')) {
        $all = sale_fetch_stores(null);
        if (is_array($all)) {
            foreach ($all as $s) {
                if (!empty($s['slug'])) {
                    $stores_by_slug[(string) $s['slug']] = $s;
                }
            }
        }
    }

    $list_class = trim(
        'sale-cal__rows sale-cal__rows--line sale-cal__rows--surface-' . $surface . ' ' . $extra_class
    );

    if (!$items) {
        echo '<div class="' . esc_attr($list_class) . ' sale-cal__rows--empty"><p>' . esc_html($empty) . '</p></div>';
        return;
    }
    ?>
  <ul class="<?php echo esc_attr($list_class); ?>">
    <?php foreach ($items as $c) :
        $slug = (string) ($c['store_slug'] ?? '');
        $store = $fixed_store ?? ($stores_by_slug[$slug] ?? null);
        $external = false;
        if ($link_mode === 'outbound') {
            $href = sale_campaign_outbound_url($c, is_array($store) ? $store : null);
            if (($href === '' || $href === '#') && is_array($store)) {
                $href = sale_outbound_url($store);
            }
            if ($href !== '' && $href !== '#') {
                $external = true;
            } else {
                $href = sale_campaign_url($c);
            }
        } else {
            $href = sale_campaign_url($c);
        }
        $initial = is_array($store) ? sale_store_initial($store) : mb_substr((string) ($c['store_name'] ?? '?'), 0, 1);
        $count_text = '';
        if ($count_mode === 'start') {
            $count_text = sale_days_until_start_label($c);
        } elseif ($count_mode === 'end') {
            $count_text = sale_days_until_end_label($c);
        }
        ?>
      <li>
        <a class="sale-cal__rows-link sale-cal__rows-link--line" href="<?php echo esc_url($href); ?>"<?php echo $external ? sale_outbound_attrs($href, is_array($store) ? $store : null, is_array($c) ? $c : null) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
          <?php if ($show_icon) : ?>
            <span class="sale-cal__rows-icon" aria-hidden="true">
              <span><?php echo esc_html($initial); ?></span>
            </span>
          <?php endif; ?>
          <span class="sale-cal__rows-main sale-cal__rows-main--line">
            <span class="sale-cal__rows-head">
              <?php if ($show_store) : ?>
                <span class="sale-cal__rows-store"><?php echo esc_html((string) ($c['store_name'] ?? '')); ?></span>
              <?php endif; ?>
              <?php if ($count_text !== '') : ?>
                <span class="sale-cal__rows-count-inline"><?php echo esc_html($count_text); ?></span>
              <?php endif; ?>
            </span>
            <span class="sale-cal__rows-title"><?php echo esc_html((string) ($c['title'] ?? '')); ?></span>
            <span class="sale-cal__rows-range">
              <?php if ($date_mode === 'until') : ?>
                <?php echo esc_html(sale_format_until($c)); ?>
              <?php else :
                  $start_parts = function_exists('sale_ticker_date_parts')
                      ? sale_ticker_date_parts((string) ($c['starts_at'] ?? ''))
                      : null;
                  $end_parts = null;
                  if (function_exists('sale_campaign_end_is_estimated') && sale_campaign_end_is_estimated($c)) {
                      $end_parts = ['date' => '', 'dow' => '', 'estimated' => true];
                  } elseif (function_exists('sale_ticker_date_parts')) {
                      $end_parts = sale_ticker_date_parts((string) ($c['ends_at'] ?? ''));
                  }
                  if ($start_parts && function_exists('sale_render_ticker_date_parts')) :
                      ?>
                <span class="sale-cal__rows-range-start"><?php sale_render_ticker_date_parts($start_parts['date'], $start_parts['dow'], '', ['small_dow' => false]); ?></span>
                      <?php
                  endif;
                  if (!empty($end_parts['estimated'])) :
                      ?>
                <span class="sale-cal__rows-range-end">- 終了日未定</span>
                      <?php
                  elseif ($end_parts && function_exists('sale_render_ticker_date_parts')) :
                      ?>
                <span class="sale-cal__rows-range-end"><?php sale_render_ticker_date_parts($end_parts['date'], $end_parts['dow'], '- ', ['small_dow' => false]); ?></span>
                      <?php
                  endif;
              endif; ?>
            </span>
          </span>
          <span class="sale-cal__rows-meta">
            <?php if ($count_text !== '') : ?>
              <span class="sale-cal__rows-count"><?php echo esc_html($count_text); ?></span>
            <?php endif; ?>
            <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
    <?php
}

/**
 * UP COMING リスト（トップ）。共通行レンダラの白箱ラッパ。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array{limit?: int, show_store?: bool, show_icon?: bool, class?: string, empty_text?: string, lead?: string} $args
 */
function sale_render_upcoming_panel(array $campaigns, array $args = []): void
{
    $class = trim('sale-cal__panel sale-cal__upcoming-panel ' . (string) ($args['class'] ?? ''));
    ?>
<section class="<?php echo esc_attr($class); ?>">
  <?php sale_render_section_heading('UP COMING', ['lead' => (string) ($args['lead'] ?? '')]); ?>
  <?php
    sale_render_campaign_row_list($campaigns, [
        'surface' => 'white',
        'show_store' => array_key_exists('show_store', $args) ? (bool) $args['show_store'] : true,
        'show_icon' => array_key_exists('show_icon', $args) ? (bool) $args['show_icon'] : true,
        'date' => 'range',
        'count' => 'start',
        'limit' => (int) ($args['limit'] ?? 5),
        'empty_text' => (string) ($args['empty_text'] ?? '近日開催予定のセールは、まだ発表されていません。'),
        'sort' => 'start',
    ]);
    ?>
</section>
    <?php
}

/**
 * OTHER SALE（枠・区切りは INFO 寄せ。行は「店「セール」／日付／>」のまま）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array{limit?: int, empty_text?: string} $args
 */
function sale_render_other_sale_list(array $campaigns, array $args = []): void
{
    $limit = max(1, (int) ($args['limit'] ?? 5));
    $empty = (string) ($args['empty_text'] ?? 'ほかのストアで開催中のセールはありません');
    $items = array_slice($campaigns, 0, $limit);
    ?>
  <div class="sale-cal__other-sale-box">
    <?php if (!$items) : ?>
      <p class="sale-cal__other-sale-empty"><?php echo esc_html($empty); ?></p>
    <?php else : ?>
      <ul class="sale-cal__other-sale-list">
        <?php foreach ($items as $c) :
            $store = trim((string) ($c['store_name'] ?? ''));
            $title = trim((string) ($c['title'] ?? ''));
            $label = $store !== ''
                ? ($title !== '' ? $store . '「' . $title . '」' : $store)
                : ($title !== '' ? '「' . $title . '」' : '');
            $count_text = sale_days_until_end_label($c);
            ?>
          <li>
            <a class="sale-cal__other-sale-link" href="<?php echo esc_url(sale_campaign_url($c)); ?>">
              <span class="sale-cal__other-sale-main">
                <span class="sale-cal__other-sale-head">
                  <?php if ($store !== '') : ?>
                    <span class="sale-cal__other-sale-store"><?php echo esc_html($store); ?></span>
                  <?php endif; ?>
                  <?php if ($count_text !== '') : ?>
                    <span class="sale-cal__other-sale-count-inline"><?php echo esc_html($count_text); ?></span>
                  <?php endif; ?>
                </span>
                <span class="sale-cal__other-sale-title sale-cal__other-sale-title--full"><?php echo esc_html($label); ?></span>
                <span class="sale-cal__other-sale-title sale-cal__other-sale-title--short"><?php echo esc_html($title); ?></span>
              </span>
              <span class="sale-cal__other-sale-meta">
                <span class="sale-cal__other-sale-date"><?php echo esc_html(sale_format_until($c)); ?></span>
                <?php if ($count_text !== '') : ?>
                  <span class="sale-cal__other-sale-count"><?php echo esc_html($count_text); ?></span>
                <?php endif; ?>
                <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
    <?php
}

/**
 * カテゴリ別ストアリンク（TOP / 下層共通）。
 *
 * @param array<int, array<string, mixed>> $stores
 * @param array{variant?: string, lead?: string, exclude_slug?: string} $args
 *   variant: section（TOP見出し）| sub（下層 OTHER SALE と同じ見出し）
 */
function sale_render_shop_list(array $stores, array $args = []): void
{
    $variant = (($args['variant'] ?? 'section') === 'sub') ? 'sub' : 'section';
    $exclude = (string) ($args['exclude_slug'] ?? '');
    $default_lead = $variant === 'sub'
        ? '掲載中のショップをカテゴリ別にまとめました。'
        : "掲載中のショップをカテゴリ別にまとめました。\nショップ名から、開催中・過去のセール時期を確認できます。";
    $lead = array_key_exists('lead', $args) ? (string) $args['lead'] : $default_lead;

    $by_cat = [];
    foreach (array_keys(sale_category_labels()) as $key) {
        $by_cat[$key] = [];
    }
    foreach ($stores as $store) {
        $slug = (string) ($store['slug'] ?? '');
        if ($exclude !== '' && $slug === $exclude) {
            continue;
        }
        $cat = (string) ($store['category'] ?? '');
        if (!isset($by_cat[$cat])) {
            $by_cat[$cat] = [];
        }
        $by_cat[$cat][] = $store;
    }

    $has_any = false;
    foreach ($by_cat as $list) {
        if ($list) {
            $has_any = true;
            break;
        }
    }
    if (!$has_any) {
        return;
    }

    $section_class = $variant === 'sub'
        ? 'sale-cal__sub-section sale-cal__shop-list'
        : 'sale-cal__shop-list';
    ?>
<section class="<?php echo esc_attr($section_class); ?>">
  <?php
    if ($variant === 'sub' && function_exists('sale_render_sub_heading')) {
        sale_render_sub_heading('SHOP LIST', $lead);
    } else {
        sale_render_section_heading('SHOP LIST', ['lead' => $lead]);
    }
    ?>
  <div class="sale-cal__shop-list-grid">
    <?php foreach ($by_cat as $key => $list) :
        if (!$list) {
            continue;
        }
        $list = function_exists('sale_sort_stores_by_name') ? sale_sort_stores_by_name($list) : $list;
        ?>
      <div class="sale-cal__shop-list-row">
        <h3 class="sale-cal__shop-list-cat"><?php echo esc_html(sale_category_label_en($key)); ?> <span class="sale-cal__shop-list-cat-ja">- <?php echo esc_html(sale_category_label($key)); ?> -</span></h3>
        <ul class="sale-cal__shop-list-names sale-cal__links-plain">
          <?php foreach ($list as $store) :
              $slug = (string) ($store['slug'] ?? '');
              if ($slug === '') {
                  continue;
              }
              ?>
            <li>
              <a href="<?php echo esc_url(home_url('/shops/' . rawurlencode($slug) . '/')); ?>">
                <?php echo esc_html((string) ($store['name'] ?? $slug)); ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>
</section>
    <?php
}

/**
 * 下層ページ共通の SHOP LIST（店舗データ取得込み）。
 *
 * @param array{variant?: string, lead?: string, exclude_slug?: string} $args
 */
function sale_render_common_shop_list(array $args = []): void
{
    if (!function_exists('sale_fetch_stores')) {
        return;
    }
    $stores = sale_fetch_stores(null);
    if (!is_array($stores) || !$stores) {
        return;
    }
    if (!isset($args['variant'])) {
        $args['variant'] = 'sub';
    }
    if (!isset($args['exclude_slug'])) {
        $current = (string) get_query_var('sale_store_slug');
        if ($current !== '') {
            $args['exclude_slug'] = $current;
        }
    }
    sale_render_shop_list($stores, $args);
}

/**
 * 下層に共通 SHOP LIST を出すか（TOP・店舗一覧は除外）。
 */
function sale_should_render_common_shop_list(): bool
{
    if (is_front_page() || is_home() || is_404()) {
        return false;
    }
    // 店舗ディレクトリ自体は一覧なので重複させない
    if (is_page('shops') && get_query_var('sale_view') === '') {
        return false;
    }
    return true;
}

/**
 * 外観 → カスタマイズ → Dear Sale で設定。未設定ならメインビジュアル2枚目。
 */
function sale_parallax_image_url(): string
{
    $url = '';
    $id = (int) get_theme_mod('sale_parallax_image_id', 0);
    if ($id > 0) {
        $url = (string) wp_get_attachment_image_url($id, 'full');
    }
    // 未設定時は MV 画像を流用（2枚目 → 1枚目の順。シングルMVだと slider2 が空）
    if ($url === '' && class_exists('SWELL_Theme')) {
        foreach (['slider2_imgid', 'slider1_imgid'] as $key) {
            $mv_id = (int) SWELL_Theme::get_setting($key);
            if ($mv_id <= 0) {
                continue;
            }
            $url = (string) wp_get_attachment_image_url($mv_id, 'full');
            if ($url !== '') {
                break;
            }
        }
    }
    return (string) apply_filters('sale_parallax_image_url', $url);
}

function sale_render_parallax_band(): void
{
    $url = sale_parallax_image_url();
    $style = $url !== '' ? ' style="background-image:url(' . esc_url($url) . ')"' : '';
    echo '<div class="sale-cal__parallax sale-cal__bleed" role="presentation"' . $style . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

add_action('customize_register', static function (WP_Customize_Manager $wp_customize): void {
    $wp_customize->add_section('sale_dear_sale', [
        'title' => 'DEAR SALE',
        'priority' => 30,
    ]);
    $wp_customize->add_setting('sale_parallax_image_id', [
        'default' => 0,
        'sanitize_callback' => 'absint',
    ]);
    $wp_customize->add_control(new WP_Customize_Media_Control($wp_customize, 'sale_parallax_image_id', [
        'label' => 'パララックス画像（トップ UP COMING 下・店舗ページ）',
        'description' => '未設定のときはメインビジュアル（2枚目があればそれ、なければ1枚目）を使います。',
        'section' => 'sale_dear_sale',
        'mime_type' => 'image',
    ]));
});

function sale_render_home_search(): void
{
    ?>
<section class="sale-cal__home-search">
  <?php sale_render_section_heading('SEARCH', ['lead' => "キーワードから気になるセールを検索できます。\nお目当てのショップやセールがあればこちらからどうぞ。"]); ?>
  <form class="sale-cal__home-search-form" role="search" method="get" action="<?php echo esc_url(home_url('/sale-list/')); ?>">
    <label class="screen-reader-text" for="sale-home-q">検索</label>
    <input id="sale-home-q" class="sale-cal__home-search-input" type="search" name="q" placeholder="ストア名・セール名" autocomplete="off" />
    <button class="sale-cal__button sale-cal__button--muted" type="submit">検索</button>
  </form>
  <p class="sale-cal__home-search-more sale-cal__links-plain">
    <a href="<?php echo esc_url(home_url('/sale-list/')); ?>">詳細検索はこちら</a>
  </p>
</section>
    <?php
}

/**
 * INFO 用日付パーツ（Y.m.d + 英曜日）。
 *
 * @return array{date: string, dow: string}
 */
function sale_home_info_date_parts(?WP_Post $page = null): array
{
    static $dow = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    try {
        if ($page instanceof WP_Post) {
            $dt = new DateTimeImmutable(get_post_time('c', true, $page));
            $dt = $dt->setTimezone(new DateTimeZone('Asia/Tokyo'));
        } else {
            $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
        }
    } catch (Exception $e) {
        $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
    }
    return [
        'date' => $dt->format('Y.m.d'),
        'dow' => $dow[(int) $dt->format('w')],
    ];
}

function sale_render_home_info(): void
{
    $items = [];
    $posts = get_posts([
        'post_type' => 'info',
        'post_status' => 'publish',
        'numberposts' => 5,
        'orderby' => 'date',
        'order' => 'DESC',
        'ignore_sticky_posts' => true,
        'suppress_filters' => false,
    ]);
    foreach ($posts as $post) {
        $parts = sale_home_info_date_parts($post);
        $items[] = [
            'date' => $parts['date'],
            'dow' => $parts['dow'],
            'label' => get_the_title($post),
            'url' => get_permalink($post),
        ];
    }
    $more_url = (string) get_post_type_archive_link('info');
    if (!$items) {
        $parts = sale_home_info_date_parts(null);
        $items[] = [
            'date' => $parts['date'],
            'dow' => $parts['dow'],
            'label' => 'サイトを公開しました',
            'url' => home_url('/about/'),
        ];
    }
    ?>
<section class="sale-cal__home-info">
  <?php sale_render_section_heading('INFO'); ?>
  <div class="sale-cal__home-info-box">
    <ul class="sale-cal__home-info-list sale-cal__links-plain">
      <?php foreach ($items as $item) : ?>
        <li>
          <a href="<?php echo esc_url((string) $item['url']); ?>">
            <?php if (!empty($item['date'])) : ?>
              <span class="sale-cal__home-info-date">
                <?php echo esc_html((string) $item['date']); ?>
                <?php if (!empty($item['dow'])) : ?>
                  <span class="sale-cal__home-info-dow"><?php echo esc_html((string) $item['dow']); ?></span>
                <?php endif; ?>
              </span>
            <?php endif; ?>
            <span class="sale-cal__home-info-label"><?php echo esc_html((string) $item['label']); ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <p class="sale-cal__home-info-more sale-cal__links-plain">
    <a href="<?php echo esc_url((string) $more_url); ?>">過去のお知らせはこちら</a>
  </p>
</section>
    <?php
}

/**
 * 店舗ページの閲覧を1件記録する（Supabase の record_store_view）。
 * ボット・ログイン中ユーザー・プリフェッチは数えない。応答を待たない。
 */
function sale_record_store_view(string $slug): void
{
    if ($slug === '' || is_user_logged_in() || is_admin()) {
        return;
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python|headless|facebookexternalhit/i', $ua)) {
        return;
    }
    $purpose = strtolower((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''));
    if (strpos($purpose, 'prefetch') !== false || strpos($purpose, 'prerender') !== false) {
        return;
    }
    $base = function_exists('sale_supabase_url') ? sale_supabase_url() : '';
    $key = function_exists('sale_supabase_anon_key') ? sale_supabase_anon_key() : '';
    if (!$base || !$key) {
        return;
    }
    wp_remote_post($base . '/rest/v1/rpc/record_store_view', [
        'timeout' => 1,
        'blocking' => false,
        'headers' => [
            'apikey' => $key,
            'Authorization' => 'Bearer ' . $key,
            'Content-Type' => 'application/json',
        ],
        'body' => wp_json_encode(['p_slug' => $slug]),
    ]);
}

/**
 * おすすめのショップ（最大 $limit 件）。
 * 抽出: まず同カテゴリの店舗。$limit 件に満たなければ、同じタグを持つ店舗（他カテゴリ）で補う。
 * 並び: ①セール中を上 ②直近30日の閲覧数が多い順 ③閲覧数が無い店はランダム（同じ日・同じ店ページでは固定）。
 *
 * @param array<string, mixed> $context_store
 * @return array<int, array<string, mixed>>
 */
function sale_recommended_stores(array $context_store, int $limit = 10): array
{
    $category = (string) ($context_store['category'] ?? '');
    $exclude = (string) ($context_store['slug'] ?? '');
    $my_tags = function_exists('sale_store_tags') ? sale_store_tags($context_store) : [];
    if (($category === '' && !$my_tags) || !function_exists('sale_fetch_stores')) {
        return [];
    }
    $stores = sale_fetch_stores(null);
    if (!is_array($stores) || is_wp_error($stores)) {
        return [];
    }
    $active_slugs = [];
    $raw = function_exists('sale_fetch_campaigns') ? sale_fetch_campaigns(null) : [];
    if (!is_wp_error($raw) && is_array($raw)) {
        $split = sale_split_campaigns(sale_filter_public_campaigns($raw));
        foreach ($split['active'] ?? [] as $c) {
            $sl = (string) ($c['store_slug'] ?? '');
            if ($sl !== '') {
                $active_slugs[$sl] = true;
            }
        }
    }
    $views = [];
    $pop = sale_supabase_get('v_store_popularity', ['select' => 'store_slug,views_30d']);
    if (!is_wp_error($pop) && is_array($pop)) {
        foreach ($pop as $r) {
            $views[(string) ($r['store_slug'] ?? '')] = (int) ($r['views_30d'] ?? 0);
        }
    }
    $seed = gmdate('Ymd') . '|' . $exclude;
    $cmp = static function ($a, $b) {
        return [$b['active'], $b['views'], $a['rand']]
            <=> [$a['active'], $a['views'], $b['rand']];
    };
    $same = [];
    $tagged = [];
    foreach ($stores as $s) {
        $slug = (string) ($s['slug'] ?? '');
        if ($slug === '' || $slug === $exclude) {
            continue;
        }
        $row = [
            'store' => $s,
            'active' => isset($active_slugs[$slug]) ? 1 : 0,
            'views' => $views[$slug] ?? 0,
            'rand' => crc32($seed . '|' . $slug),
        ];
        if ($category !== '' && (string) ($s['category'] ?? '') === $category) {
            $same[] = $row;
        } elseif ($my_tags && array_intersect($my_tags, sale_store_tags($s))) {
            $tagged[] = $row;
        }
    }
    // まず同カテゴリ。10件に満たなければ同タグの店（他カテゴリ）まで広げる。
    usort($same, $cmp);
    $rows = array_slice($same, 0, $limit);
    if (count($rows) < $limit && $tagged) {
        usort($tagged, $cmp);
        $rows = array_merge($rows, array_slice($tagged, 0, $limit - count($rows)));
    }
    // 表示は、セール中を上・人気順・ランダムの順
    usort($rows, $cmp);
    return array_map(static function ($r) {
        $r['store']['_on_sale'] = (bool) $r['active'];
        return $r['store'];
    }, $rows);
}

function sale_render_sidebar_ad_slot(string $label = 'AD'): void
{
    // AdSense 審査通過までは何も出さない（filter で広告 HTML を渡すと表示）
    $html = (string) apply_filters('sale_sidebar_ad_html', '', $label);
    if ($html === '') {
        return;
    }
    echo '<div class="sale-cal__ad-slot" aria-label="' . esc_attr($label) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function sale_render_sidebar(?array $context_store = null): void
{
    $raw = function_exists('sale_fetch_campaigns') ? sale_fetch_campaigns(null) : [];
    $active = [];
    if (!is_wp_error($raw) && is_array($raw)) {
        $active = sale_split_campaigns(sale_filter_public_campaigns($raw))['active'] ?? [];
        usort($active, static function ($a, $b) {
            return strcmp((string) ($a['ends_at'] ?? ''), (string) ($b['ends_at'] ?? ''));
        });
    }
    $view = (string) get_query_var('sale_view');
    $show_related = ($view === 'store' || $view === 'sale') && is_array($context_store);
    $related = $show_related ? sale_recommended_stores($context_store, 10) : [];
    if ($show_related) {
        sale_record_store_view((string) ($context_store['slug'] ?? ''));
    }
    ?>
<aside class="sale-cal__sidebar l-sidebar" role="complementary">
  <?php sale_render_sidebar_ad_slot('Advertisement'); ?>

  <section class="sale-cal__side-block sale-cal__side-block--active">
    <?php sale_render_section_heading('セール開催中', ['class' => 'sale-cal__heading--side']); ?>
    <?php if (!$active) : ?>
      <p class="sale-cal__empty">開催中のセールはありません</p>
    <?php else : ?>
      <ul class="sale-cal__side-list sale-cal__links-plain">
        <?php foreach (array_slice($active, 0, 10) as $c) :
            $store = trim((string) ($c['store_name'] ?? ''));
            $title = trim((string) ($c['title'] ?? ''));
            $name = $store !== ''
                ? ($title !== '' ? $store . '「' . $title . '」' : $store)
                : ($title !== '' ? '「' . $title . '」' : '');
            $date = '';
            if (!(function_exists('sale_campaign_end_is_estimated') && sale_campaign_end_is_estimated($c))) {
                $parts = function_exists('sale_ticker_date_parts')
                    ? sale_ticker_date_parts((string) ($c['ends_at'] ?? ''))
                    : null;
                if ($parts && ($parts['date'] ?? '') !== '') {
                    $date = (string) $parts['date'];
                    if (($parts['dow'] ?? '') !== '') {
                        $date .= ' ' . (string) $parts['dow'];
                    }
                }
            } else {
                $date = '終了日未定';
            }
            $line = $date !== '' ? $name . ' ~ ' . $date : $name;
            $urgency = sale_side_end_urgency($c);
            ?>
          <li>
            <a href="<?php echo esc_url(sale_campaign_url($c)); ?>">
              <span class="sale-cal__side-line">
                <?php echo esc_html($line); ?>
                <?php if ($urgency) : ?>
                  <span class="sale-cal__side-urgency sale-cal__side-urgency--<?php echo esc_attr($urgency['tone']); ?>"><?php echo esc_html($urgency['label']); ?></span>
                <?php endif; ?>
              </span>
              <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="sale-cal__side-more sale-cal__links-plain">
        <a href="<?php echo esc_url(home_url('/sale-list/')); ?>">VIEW ALL SALES &gt;</a>
      </p>
    <?php endif; ?>
  </section>

  <?php if ($show_related) : ?>
  <section class="sale-cal__side-block sale-cal__side-block--boxed">
    <h2 class="sale-cal__side-title sale-cal__sub-title">おすすめのショップ</h2>
    <?php if (!$related) : ?>
      <p class="sale-cal__empty">おすすめのショップはまだありません</p>
    <?php else : ?>
      <ul class="sale-cal__side-ranked sale-cal__links-plain">
        <?php foreach ($related as $store) :
            $slug = (string) ($store['slug'] ?? '');
            ?>
          <li>
            <a href="<?php echo esc_url(home_url('/shops/' . rawurlencode($slug) . '/')); ?>">
              <span class="sale-cal__side-dot" aria-hidden="true">・</span>
              <span class="sale-cal__side-name"><?php echo esc_html((string) ($store['name'] ?? $slug)); ?></span>
              <?php if (!empty($store['_on_sale'])) : ?>
                <span class="sale-cal__side-onsale">セール中</span>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php sale_render_sidebar_ad_slot('Advertisement'); ?>
</aside>
    <?php
}

/**
 * 店舗一覧の行（SHOPS ページ・SALE LIST 検索結果で共通）。
 *
 * @param array<int, array<string, mixed>> $items
 */
function sale_render_store_rows(array $items): void
{
    ?>
    <ul class="sale-cal__rows sale-cal__rows--lines sale-cal__store-rows">
    <?php foreach ($items as $store) :
        $slug = (string) ($store['slug'] ?? '');
        if ($slug === '') {
            continue;
        }
        $href = home_url('/shops/' . rawurlencode($slug) . '/');
        $name = (string) ($store['name'] ?? $slug);
        $cat = sale_category_label((string) ($store['category'] ?? ''));
        $store_tags = sale_store_tags($store);
        $tag_items = array_map(static function ($t): string {
            return '#' . ltrim((string) $t, '#');
        }, $store_tags ?: []);
        ?>
      <li>
        <a class="sale-cal__rows-link sale-cal__store-rows-link" href="<?php echo esc_url($href); ?>">
          <span class="sale-cal__store-rows-main">
            <span class="sale-cal__store-rows-title">
              <?php if ($cat !== '') : ?>
                <span class="sale-cal__store-rows-cat"><?php echo esc_html($cat); ?></span>
              <?php endif; ?>
              <span class="sale-cal__store-rows-name"><?php echo esc_html($name); ?></span>
            </span>
            <?php if ($tag_items) : ?>
              <span class="sale-cal__store-rows-tags"><?php
                foreach ($tag_items as $i => $tag_text) {
                    echo ($i > 0 ? ' ' : '') . '<span class="sale-cal__store-rows-tag">' . esc_html($tag_text) . '</span>';
                    // スマホ：タグが3つ以上のときは、2つ目の後で改行する（PC では改行しない）
                    if ($i === 1 && count($tag_items) > 2) {
                        echo '<br class="sale-cal__store-rows-br" />';
                    }
                }
              ?></span>
            <?php endif; ?>
          </span>
          <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
        </a>
      </li>
    <?php endforeach; ?>
    </ul>
    <?php
}

/**
 * 日時を「m.d dow」「H:i」に分解（開始日だけ年を付ける）（JST）。
 *
 * @return array{date: string, dow: string, time: string}|null
 */
function sale_bar_point(string $iso, bool $with_time, bool $with_year = false): ?array
{
    $parts = sale_ticker_date_parts($iso);
    if (!$parts) {
        return null;
    }
    $time = '';
    $year = '';
    try {
        $dt = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'));
        $year = $with_year ? $dt->format('Y') . '.' : '';
        if ($with_time) {
            $time = $dt->format('H:i');
        }
    } catch (Exception $e) {
        $time = '';
    }
    return ['date' => $year . $parts['date'], 'dow' => $parts['dow'], 'time' => $time];
}

/**
 * 「あと◯時間」「あと◯日」。24時間未満（かつ当日）は時間、それ以外は暦日。
 * 時刻が空（日付だけ）の当日は、時間を出さず「本日まで／本日から」。
 */
function sale_bar_remaining(string $iso, bool $time_known = true, string $edge = 'end'): string
{
    $days = sale_calendar_days_until($iso);
    if ($days === null) {
        return '';
    }
    if ($days === 0 && !$time_known) {
        return $edge === 'start' ? '本日から' : '本日まで';
    }
    if ($days === 0) {
        try {
            $tz = new DateTimeZone('Asia/Tokyo');
            $diff = (new DateTimeImmutable($iso))->setTimezone($tz)->getTimestamp() - (new DateTimeImmutable('now', $tz))->getTimestamp();
        } catch (Exception $e) {
            return '';
        }
        return 'あと' . max(1, (int) ceil($diff / HOUR_IN_SECONDS)) . '時間';
    }
    return 'あと' . $days . '日';
}

/**
 * 検索結果用：セール帯風の行リスト（開催中・開催予定・終了で共通）。
 * ショップ名「セール名」＋期間2行（時間つき）。開催中=あと◯で終了 / 開催予定=開催まであと◯（ライム地）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 */
function sale_render_result_bars(array $campaigns): void
{
    if (!$campaigns) {
        return;
    }
    ?>
<ul class="sale-cal__result-bars">
    <?php foreach ($campaigns as $c) :
        $store = trim((string) ($c['store_name'] ?? ''));
        $title = trim((string) ($c['title'] ?? ''));
        $href = sale_campaign_url($c);
        $raw_state = (string) ($c['schedule_state'] ?? '');
        $state = in_array($raw_state, ['active', 'upcoming'], true) ? $raw_state : 'ended';
        $state_label = ['active' => '開催中', 'upcoming' => '開催予定', 'ended' => '終了'][$state];
        $start = sale_bar_point((string) ($c['starts_at'] ?? ''), sale_time_is_known($c, 'starts_time_known'), true);
        $estimated = sale_campaign_end_is_estimated($c);
        $end = $estimated ? null : sale_bar_point((string) ($c['ends_at'] ?? ''), sale_time_is_known($c, 'ends_time_known'));
        $note = '';
        if ($state === 'active' && !$estimated) {
            $left = sale_bar_remaining((string) ($c['ends_at'] ?? ''), sale_time_is_known($c, 'ends_time_known'), 'end');
            $note = $left;
        } elseif ($state === 'upcoming') {
            $left = sale_bar_remaining((string) ($c['starts_at'] ?? ''), sale_time_is_known($c, 'starts_time_known'), 'start');
            $note = $left;
        }
        ?>
  <li class="sale-cal__result-bar is-<?php echo esc_attr($state); ?>">
    <a class="sale-cal__result-bar-link" href="<?php echo esc_url($href); ?>">
      <span class="sale-cal__result-bar-copy">
        <span class="sale-cal__result-bar-status">
          <span class="sale-cal__result-bar-badge"><?php echo esc_html($state_label); ?></span>
          <?php if ($note !== '') : ?>
            <span class="sale-cal__result-bar-note"><?php echo esc_html($note); ?></span>
          <?php endif; ?>
        </span>
        <span class="sale-cal__result-bar-title"><?php echo esc_html($store !== '' ? ($title !== '' ? $store . '「' . $title . '」' : $store) : $title); ?></span>
      </span>
      <span class="sale-cal__result-bar-dates">
        <?php if ($start) : ?>
          <span class="sale-cal__result-bar-start"><?php
            echo esc_html($start['date']) . ' <span class="sale-cal__ticker-dow">' . esc_html($start['dow']) . '</span>';
            echo $start['time'] !== '' ? ' ' . esc_html($start['time']) : '';
            ?></span>
        <?php endif; ?>
        <?php if ($estimated) : ?>
          <span class="sale-cal__result-bar-end">- 終了日未定</span>
        <?php elseif ($end) : ?>
          <span class="sale-cal__result-bar-end"><?php
            echo '- ' . esc_html($end['date']) . ' <span class="sale-cal__ticker-dow">' . esc_html($end['dow']) . '</span>';
            echo $end['time'] !== '' ? ' ' . esc_html($end['time']) : '';
            ?></span>
        <?php endif; ?>
      </span>
      <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
    </a>
  </li>
    <?php endforeach; ?>
</ul>
    <?php
}

const SALE_PER_PAGE = 30;

function sale_request_page(): int
{
    return isset($_GET['sale_page']) ? max(1, (int) $_GET['sale_page']) : 1;
}

/**
 * 現在のクエリを保ったままページ番号だけ変えた URL。
 */
function sale_page_url(string $base, int $page, string $anchor = ''): string
{
    $args = map_deep(wp_unslash($_GET), 'sanitize_text_field');
    unset($args['sale_page']);
    if ($page > 1) {
        $args['sale_page'] = $page;
    }
    $url = $args ? add_query_arg($args, $base) : $base;
    return $url . ($anchor !== '' ? '#' . $anchor : '');
}

/**
 * ページ送り（前へ / 番号 / 次へ）。1ページに収まるときは何も出さない。
 */
function sale_render_pagination(int $total, int $per_page, int $page, string $base, string $anchor = ''): void
{
    $pages = (int) ceil($total / max(1, $per_page));
    if ($pages <= 1) {
        return;
    }
    $show = [1, $pages];
    for ($i = $page - 2; $i <= $page + 2; $i++) {
        if ($i >= 1 && $i <= $pages) {
            $show[] = $i;
        }
    }
    $show = array_values(array_unique($show));
    sort($show);
    ?>
<nav class="sale-cal__pager" aria-label="ページ送り">
    <?php if ($page > 1) : ?>
  <a class="sale-cal__pager-link sale-cal__pager-prev" href="<?php echo esc_url(sale_page_url($base, $page - 1, $anchor)); ?>">&lt; 前へ</a>
    <?php endif; ?>
    <?php
    $prev = 0;
    foreach ($show as $n) :
        if ($prev && $n - $prev > 1) :
            ?>
  <span class="sale-cal__pager-gap" aria-hidden="true">…</span>
            <?php
        endif;
        $prev = $n;
        if ($n === $page) :
            ?>
  <span class="sale-cal__pager-link is-current" aria-current="page"><?php echo esc_html((string) $n); ?></span>
        <?php else : ?>
  <a class="sale-cal__pager-link" href="<?php echo esc_url(sale_page_url($base, $n, $anchor)); ?>"><?php echo esc_html((string) $n); ?></a>
        <?php
        endif;
    endforeach;
    ?>
    <?php if ($page < $pages) : ?>
  <a class="sale-cal__pager-link sale-cal__pager-next" href="<?php echo esc_url(sale_page_url($base, $page + 1, $anchor)); ?>">次へ &gt;</a>
    <?php endif; ?>
</nav>
    <?php
}

/**
 * セール一覧（開催中→開催予定→終了の順に1つのリストにして30件ずつページ送り）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 */
function sale_render_unified_list(array $campaigns, string $empty_text = '該当するセールはありません'): void
{
    $split = sale_split_campaigns($campaigns);
    $all = array_merge(
        sale_sort_campaigns_soonest_end($split['active']),
        sale_sort_campaigns_soonest_start($split['upcoming']),
        sale_sort_campaigns_latest_end($split['ended'])
    );
    if (!$all) {
        echo '<p class="sale-cal__empty">' . esc_html($empty_text) . '</p>';
        return;
    }
    $total = count($all);
    $pages = max(1, (int) ceil($total / SALE_PER_PAGE));
    $page = min(sale_request_page(), $pages);
    echo '<div id="sale-list-results">';
    sale_render_result_bars(array_slice($all, ($page - 1) * SALE_PER_PAGE, SALE_PER_PAGE));
    sale_render_pagination($total, SALE_PER_PAGE, $page, home_url('/sale-list/'), 'sale-list-results');
    echo '</div>';
}

/**
 * トップ FV：メインビジュアルの画像（<picture>）を差し替える。
 * - PC（561px 以上）：ループ動画（assets/key-visual.mp4）。スマホでは動画を読み込まない（幅を見て JS で src を入れる）。
 * - スマホ（560px 以下）：静止画のスライドショー（assets/mv-sp/key-*.jpg。CSS のみ。5 枚前提）。
 * 元の画像は動画の poster（読み込み前・再生できない環境の表示）として残す。動画ファイルが無ければ何もしない。
 */
function sale_mv_replace_image_with_video(string $html): string
{
    $dir = get_stylesheet_directory();
    $uri = get_stylesheet_directory_uri();
    $path = $dir . '/assets/key-visual.mp4';
    if (!file_exists($path)) {
        return $html;
    }
    $video_url = $uri . '/assets/key-visual.mp4?v=' . (string) filemtime($path);

    $slides = '';
    $files = glob($dir . '/assets/mv-sp/key-*.jpg');
    if (is_array($files)) {
        sort($files);
        foreach ($files as $file) {
            $size = @getimagesize($file);
            $wh = is_array($size) ? ' width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"' : '';
            $slides .= '<img src="' . esc_url($uri . '/assets/mv-sp/' . basename($file) . '?v=' . (string) filemtime($file))
                . '" alt=""' . $wh . ' loading="lazy" decoding="async">';
        }
    }

    return (string) preg_replace_callback(
        '#<picture class="p-mainVisual__imgLayer[^"]*">(.*?)</picture>#s',
        static function (array $m) use ($video_url, $slides): string {
            $poster = '';
            if (preg_match('#<img[^>]*\ssrc="([^"]+)"#', $m[1], $img)) {
                $poster = $img[1];
            }
            $out = '<div class="p-mainVisual__imgLayer c-filterLayer__img">'
                . '<video class="p-mainVisual__img u-obf-cover sale-mv-video" muted loop playsinline preload="auto"'
                . ' data-src="' . esc_url($video_url) . '"'
                . ($poster !== '' ? ' poster="' . esc_url($poster) . '"' : '')
                . ' aria-hidden="true" tabindex="-1"></video>';
            if ($slides !== '') {
                $out .= '<div class="sale-mv-slides" aria-hidden="true">' . $slides . '</div>';
            }
            // 561px 以上のときだけ動画を読み込んで再生する（スマホは静止画スライド）
            $out .= '<script>(function(){var v=document.currentScript.parentNode.querySelector("video.sale-mv-video");'
                . 'if(!v)return;var q=window.matchMedia("(min-width:561px)");'
                . 'function go(){if(!q.matches||v.getAttribute("src"))return;v.src=v.getAttribute("data-src");v.muted=true;var p=v.play();if(p&&p.catch)p.catch(function(){});}'
                . 'go();if(q.addEventListener)q.addEventListener("change",go);})();</script></div>';
            return $out;
        },
        $html,
        1
    );
}

/**
 * トップ：FV タイトル「ALL SALES, ONE PLACE.」にスマホ専用の改行を入れる（文言はカスタマイザー側のまま）。
 * あわせて、ヘッダーとメインビジュアルの間に開催中セールの帯（ティッカー）を差し込む（下層ページと同じ位置）。
 */
add_action('template_redirect', static function (): void {
    if (!is_front_page()) {
        return;
    }
    $ticker_html = '';
    if (function_exists('sale_render_active_ticker')) {
        ob_start();
        sale_render_active_ticker();
        $ticker_html = (string) ob_get_clean();
    }
    ob_start(static function (string $html) use ($ticker_html): string {
        $html = str_replace(
            'ALL SALES, ONE PLACE.</div>',
            'ALL SALES,<br class="sale-mv-br">ONE PLACE.</div>',
            $html
        );
        // トップの H1 は FV のタイトル。ヘッダーのロゴ（SWELL がトップだけ H1 にする）は div に戻す
        $html = (string) preg_replace('#<div class="p-mainVisual__slideTitle">(.*?)</div>#s', '<h1 class="p-mainVisual__slideTitle">$1</h1>', $html, 1, $h1_count);
        if ($h1_count > 0) {
            $html = (string) preg_replace('#<h1 class="(c-headLogo[^"]*)">(.*?)</h1>#s', '<div class="$1">$2</div>', $html);
        }
        $html = sale_mv_replace_image_with_video($html);
        if ($ticker_html !== '') {
            $pos = strpos($html, '<div id="main_visual"');
            if ($pos !== false) {
                $html = substr($html, 0, $pos) . $ticker_html . substr($html, $pos);
            }
        }
        return $html;
    });
});

/**
 * ヘッダーの虫眼鏡アイコン：検索モーダルを開かず SALE LIST へ移動する。
 */
add_action('wp_footer', static function (): void {
    $url = esc_url(home_url('/sale-list/'));
    ?>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('.l-header [data-onclick="toggleSearch"], .p-spHeader [data-onclick="toggleSearch"], .c-iconBtn[data-onclick="toggleSearch"]');
  if (!b) return;
  e.preventDefault();
  e.stopImmediatePropagation();
  window.location.href = <?php echo wp_json_encode($url); ?>;
}, true);
</script>
    <?php
}, 99);

/**
 * 共通CTAボタン：ラベルが長くて溢れるときは、1行のまま文字を縮小して収める（最小 11px）。
 */
add_action('wp_footer', static function (): void {
    ?>
<script>
(function () {
  function fit() {
    document.querySelectorAll('.sale-cal__more-cta .sale-cal__button').forEach(function (btn) {
      var label = btn.querySelector('.sale-cal__more-cta-label');
      if (!label) return;
      btn.style.fontSize = '';
      var size = parseFloat(getComputedStyle(btn).fontSize);
      // ラベルは幅100%のブロックなので、文字が内側に収まらないときは scrollWidth が clientWidth を超える
      while (size > 11 && label.scrollWidth > label.clientWidth + 1) {
        size -= 0.5;
        btn.style.fontSize = size + 'px';
      }
    });
  }
  var t;
  function later() { clearTimeout(t); t = setTimeout(fit, 100); }
  window.addEventListener('load', fit);
  window.addEventListener('resize', later);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
  fit();
})();
</script>
    <?php
}, 99);
