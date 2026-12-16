<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 回遊・リスト表示の共通パーツ。
 */

/**
 * 状態フィルタ（複数選択）。state[] があればそれ、フォーム送信済み（sf）で未選択なら全状態、
 * 初回表示は 開催中＋開催予定（終了は除外）。
 *
 * @return list<string>
 */
function sale_request_states(): array
{
    $all = ['active', 'upcoming', 'ended'];
    $raw = $_GET['state'] ?? [];
    $raw = is_array($raw) ? $raw : [$raw];
    $picked = [];
    foreach ($raw as $v) {
        $v = sanitize_key(wp_unslash((string) $v));
        if (in_array($v, $all, true)) {
            $picked[$v] = $v;
        }
    }
    if ($picked) {
        return array_values(array_intersect($all, $picked));
    }
    return isset($_GET['sf']) ? $all : ['active', 'upcoming'];
}

/**
 * @return array{
 *   q: string,
 *   store: string,
 *   title: string,
 *   from: string,
 *   to: string,
 *   state: list<string>,
 *   cat: string
 * }
 */
function sale_request_search_params(): array
{
    $get = static function (string $key): string {
        if (!isset($_GET[$key])) {
            return '';
        }
        return trim(sanitize_text_field(wp_unslash($_GET[$key])));
    };

    $from = $get('from');
    $to = $get('to');
    if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $from = '';
    }
    if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $to = '';
    }

    $state = sale_request_states();

    $cat = $get('sale_cat') !== '' ? $get('sale_cat') : $get('cat');
    $labels = function_exists('sale_category_labels') ? sale_category_labels() : [];
    if ($cat !== '' && $cat !== 'all' && !isset($labels[$cat])) {
        $cat = '';
    }
    if ($cat === 'all') {
        $cat = '';
    }

    return [
        'q' => $get('q'),
        'store' => $get('store'),
        'title' => $get('title'),
        'from' => $from,
        'to' => $to,
        'state' => $state,
        'cat' => $cat,
    ];
}

/**
 * @param array<string, string> $params
 */
function sale_search_has_criteria(array $params): bool
{
    foreach (['q', 'store', 'title', 'from', 'to', 'cat'] as $key) {
        if (!empty($params[$key])) {
            return true;
        }
    }
    return false;
}

/**
 * カテゴリ以外の検索条件（キーワード等）が入っているか。
 *
 * @param array<string, string> $params
 */
function sale_search_has_query(array $params): bool
{
    foreach (['q', 'store', 'title', 'from', 'to'] as $key) {
        if (!empty($params[$key])) {
            return true;
        }
    }
    return false;
}

/**
 * @param array<string, string> $params
 * @return list<string>
 */
function sale_search_criteria_labels(array $params): array
{
    $labels = [];
    if ($params['q'] !== '') {
        $labels[] = 'キーワード「' . $params['q'] . '」';
    }
    if ($params['store'] !== '') {
        $shop_name = $params['store'];
        if (function_exists('sale_fetch_stores')) {
            foreach ((array) sale_fetch_stores(null) as $shop) {
                if ((string) ($shop['slug'] ?? '') === $params['store']) {
                    $shop_name = (string) ($shop['name'] ?? $shop_name);
                    break;
                }
            }
        }
        $labels[] = 'ショップ「' . $shop_name . '」';
    }
    if ($params['title'] !== '') {
        $labels[] = 'セール名「' . $params['title'] . '」';
    }
    if ($params['from'] !== '' || $params['to'] !== '') {
        $from = $params['from'] !== '' ? $params['from'] : '…';
        $to = $params['to'] !== '' ? $params['to'] : '…';
        $labels[] = '期間 ' . $from . '〜' . $to;
    }
    if ($params['state'] && count($params['state']) < 3) {
        $state_labels = [
            'active' => '開催中',
            'upcoming' => '開催予定',
            'ended' => '終了',
        ];
        $labels[] = '状態「' . implode('・', array_map(static function ($st) use ($state_labels) {
            return $state_labels[$st] ?? $st;
        }, $params['state'])) . '」';
    }
    if ($params['cat'] !== '') {
        $labels[] = 'カテゴリ「' . sale_category_label($params['cat']) . '」';
    }
    return $labels;
}

function sale_text_contains(string $haystack, string $needle): bool
{
    if ($needle === '' || $haystack === '') {
        return false;
    }
    if (function_exists('mb_stripos')) {
        return mb_stripos($haystack, $needle) !== false;
    }
    return stripos($haystack, $needle) !== false;
}

/**
 * キャンペーン期間と検索期間が交差するか。
 */
function sale_campaign_overlaps_range(array $campaign, string $from, string $to): bool
{
    if ($from === '' && $to === '') {
        return true;
    }

    try {
        $tz = new DateTimeZone('Asia/Tokyo');
        $starts = new DateTimeImmutable((string) ($campaign['starts_at'] ?? ''), $tz);
        $ends = new DateTimeImmutable((string) ($campaign['ends_at'] ?? ''), $tz);
        $range_start = $from !== ''
            ? new DateTimeImmutable($from . ' 00:00:00', $tz)
            : new DateTimeImmutable('1970-01-01 00:00:00', $tz);
        $range_end = $to !== ''
            ? new DateTimeImmutable($to . ' 23:59:59', $tz)
            : new DateTimeImmutable('2100-12-31 23:59:59', $tz);
    } catch (Exception $e) {
        return false;
    }

    return $starts <= $range_end && $ends >= $range_start;
}

/**
 * 公開キャンペーン＋店舗を複合条件で検索（終了セールも含む）。全項目任意。
 *
 * @param array<string, string>|string $params_or_q
 * @return array{campaigns: array<int, array<string, mixed>>, stores: array<int, array<string, mixed>>}|\WP_Error
 */
function sale_search_catalog($params_or_q)
{
    if (is_string($params_or_q)) {
        $params = sale_request_search_params();
        $params['q'] = trim($params_or_q);
    } else {
        $params = array_merge(sale_request_search_params(), $params_or_q);
    }

    if (!sale_search_has_criteria($params)) {
        return ['campaigns' => []];
    }

    $campaigns_raw = sale_fetch_campaigns(null);
    if (is_wp_error($campaigns_raw)) {
        return $campaigns_raw;
    }

    $campaigns = [];
    foreach (sale_filter_public_campaigns($campaigns_raw) as $c) {
        if ($params['state'] && !in_array((string) ($c['schedule_state'] ?? ''), $params['state'], true)) {
            continue;
        }
        if ($params['cat'] !== '' && (string) ($c['store_category'] ?? '') !== $params['cat']) {
            continue;
        }
        if ($params['store'] !== '') {
            // セレクトの値は slug（完全一致）。手入力の店名は部分一致で互換。
            if ((string) ($c['store_slug'] ?? '') !== $params['store']
                && !sale_text_contains((string) ($c['store_name'] ?? ''), $params['store'])
            ) {
                continue;
            }
        }
        if ($params['title'] !== '') {
            $title_blob = (string) ($c['title'] ?? '') . ' ' . wp_strip_all_tags((string) ($c['summary'] ?? ''));
            if (!sale_text_contains($title_blob, $params['title'])) {
                continue;
            }
        }
        if ($params['q'] !== '') {
            $blob = implode(' ', [
                (string) ($c['title'] ?? ''),
                wp_strip_all_tags((string) ($c['summary'] ?? '')),
                (string) ($c['store_name'] ?? ''),
                (string) ($c['store_slug'] ?? ''),
                sale_category_label($c['store_category'] ?? ''),
            ]);
            if (!sale_text_contains($blob, $params['q'])) {
                continue;
            }
        }
        if (!sale_campaign_overlaps_range($c, $params['from'], $params['to'])) {
            continue;
        }
        $campaigns[] = $c;
    }

    usort($campaigns, static function ($a, $b) {
        $rank = static function ($c): int {
            $state = (string) ($c['schedule_state'] ?? '');
            if ($state === 'active') {
                return 0;
            }
            if ($state === 'upcoming') {
                return 1;
            }
            return 2;
        };
        $ra = $rank($a);
        $rb = $rank($b);
        if ($ra !== $rb) {
            return $ra <=> $rb;
        }
        return strcmp((string) ($b['starts_at'] ?? ''), (string) ($a['starts_at'] ?? ''));
    });

    return ['campaigns' => $campaigns];
}

/**
 * @param array<int, array<string, mixed>> $items
 * @param array{show_store?: bool, exclude_id?: string} $opts
 */
function sale_render_campaign_rows(array $items, string $status_key, string $status_label, array $opts = []): void
{
    unset($status_label);
    $exclude_id = (string) ($opts['exclude_id'] ?? '');
    if ($exclude_id !== '') {
        $items = array_values(array_filter($items, static function ($c) use ($exclude_id): bool {
            return (string) ($c['id'] ?? '') !== $exclude_id;
        }));
    }
    $date = $status_key === 'upcoming' ? 'range' : 'until';
    $count = $status_key === 'upcoming' ? 'start' : ($status_key === 'ended' ? 'none' : 'end');
    sale_render_campaign_row_list($items, [
        'surface' => 'alt',
        'show_store' => !empty($opts['show_store']),
        'show_icon' => true,
        'date' => $date,
        'count' => $count,
        'limit' => max(1, count($items) ?: 1),
        'sort' => $status_key === 'upcoming' ? 'start' : '',
        'empty_text' => '該当するセールはありません',
    ]);
}

/**
 * @param array<int, array<string, mixed>> $items
 */
function sale_render_campaign_section(string $title, array $items, string $status_key, array $opts = []): void
{
    $empty_ok = !empty($opts['allow_empty']);
    if (!$items && !$empty_ok) {
        return;
    }
    $status_label = (string) ($opts['status_label'] ?? $title);
    ?>
<section class="sale-cal__section">
  <h2 class="sale-cal__section-title"><?php echo esc_html($title); ?></h2>
  <?php if (!$items) : ?>
    <p class="sale-cal__empty">該当するセールはありません。</p>
  <?php else : ?>
    <?php sale_render_campaign_rows($items, $status_key, $status_label, $opts); ?>
  <?php endif; ?>
</section>
    <?php
}


/**
 * SALE LIST 右カラム：検索条件があるときの結果（終了セールも対象）。
 *
 * @param array<string, string> $params
 * @param string[] $tags
 */
function sale_render_list_search_results(array $params, $tags = []): void
{
    $found = sale_search_catalog($params);
    if (is_wp_error($found)) {
        echo '<p class="sale-cal__error">' . esc_html($found->get_error_message()) . '</p>';
        return;
    }

    $campaigns = $found['campaigns'];
    if ($tags) {
        $all_stores = sale_fetch_stores(null);
        if (is_array($all_stores)) {
            $campaigns = sale_filter_campaigns_by_tag($campaigns, $tags, $all_stores);
        }
    }
    if (!$campaigns) :
        ?>
<p class="sale-cal__empty">該当するセールはありません。条件を減らしてお試しください。</p>
        <?php
        return;
    endif;

    if ($campaigns) :
        ?>
<section class="sale-cal__sub-section">
        <?php sale_render_unified_list($campaigns); ?>
</section>
        <?php
    endif;
}
