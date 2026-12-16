<?php

if (!defined('ABSPATH')) {
    exit;
}

function sale_cache_ttl(): int
{
    return (int) sale_get_option('cache_ttl', '300');
}

/**
 * @return array<int, array<string, mixed>>|\WP_Error
 */
function sale_supabase_get(string $path, array $query = [])
{
    $base = sale_supabase_url();
    $key = sale_supabase_anon_key();

    if (!$base || !$key) {
        return new WP_Error('sale_config', 'Supabase URL / anon key が未設定です。設定 → セールカレンダー を確認してください。');
    }

    $url = $base . '/rest/v1/' . ltrim($path, '/');
    if ($query) {
        $url = add_query_arg($query, $url);
    }

    // 同じ問い合わせは 1 リクエスト内で 1 回だけ（成功も失敗も使い回す）
    static $memo = [];
    $cache_key = 'sale_sb_' . md5($url);
    if (array_key_exists($cache_key, $memo)) {
        return $memo[$cache_key];
    }
    $ttl = sale_cache_ttl();
    if ($ttl > 0) {
        $cached = get_transient($cache_key);
        if ($cached !== false && is_array($cached)) {
            // 「列が無い」などの失敗も覚えておく（毎回 Supabase に無駄打ちしない）。purge で一緒に消える。
            if (isset($cached['__sale_err']) && is_string($cached['__sale_err'])) {
                return $memo[$cache_key] = new WP_Error('sale_http', $cached['__sale_err']);
            }
            return $memo[$cache_key] = $cached;
        }
    }

    $response = wp_remote_get($url, [
        'timeout' => 15,
        'headers' => [
            'apikey' => $key,
            'Authorization' => 'Bearer ' . $key,
            'Accept' => 'application/json',
        ],
    ]);

    if (is_wp_error($response)) {
        return $response;
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if ($code < 200 || $code >= 300) {
        $message = is_array($data) && isset($data['message'])
            ? (string) $data['message']
            : 'HTTP ' . $code;
        // 列が無いなどスキーマ由来の失敗は、フォールバックのたびに再送しないよう短時間だけ覚える
        if ($ttl > 0 && $code >= 400 && $code < 500 && stripos($message, 'does not exist') !== false) {
            set_transient($cache_key, ['__sale_err' => $message], min($ttl, 300));
        }
        return $memo[$cache_key] = new WP_Error('sale_http', $message);
    }

    if (!is_array($data)) {
        return new WP_Error('sale_json', 'JSONの解析に失敗しました');
    }

    if ($ttl > 0) {
        set_transient($cache_key, $data, $ttl);
    }

    return $memo[$cache_key] = $data;
}

/**
 * description / tags カラム未適用の環境では、その列を外して再取得する。
 *
 * @param array<string, mixed>|\WP_Error $result
 * @param array<string, string> $query
 * @return array<int, array<string, mixed>>|\WP_Error|null
 */
function sale_store_select_fallback($result, array $query)
{
    if (!is_wp_error($result)) {
        return null;
    }
    $message = $result->get_error_message();
    $select = $query['select'] ?? '';
    $changed = false;
    if (strpos($message, 'description') !== false && strpos($select, 'description,') !== false) {
        $select = str_replace('description,', '', $select);
        $changed = true;
    }
    if (strpos($message, 'tags') !== false && strpos($select, ',tags') !== false) {
        $select = str_replace(',tags', '', $select);
        $changed = true;
    }
    if (!$changed) {
        return null;
    }
    $query['select'] = $select;
    return sale_supabase_get('stores', $query);
}

/**
 * @return array<int, array<string, mixed>>|\WP_Error
 */
function sale_fetch_stores(?string $category = null)
{
    $query = [
        'select' => 'id,slug,name,category,description,official_url,affiliate_url,is_active,tags',
        'is_active' => 'eq.true',
        'order' => 'name.asc',
    ];
    if ($category && $category !== 'all') {
        $query['category'] = 'eq.' . $category;
    }
    $result = sale_supabase_get('stores', $query);
    $fallback = sale_store_select_fallback($result, $query);
    if ($fallback !== null) {
        return $fallback;
    }
    return $result;
}

/**
 * @return array<string, mixed>|null|\WP_Error
 */
function sale_fetch_store_by_slug(string $slug)
{
    $query = [
        'select' => 'id,slug,name,category,description,official_url,affiliate_url,is_active,tags,updated_at',
        'slug' => 'eq.' . $slug,
        'is_active' => 'eq.true',
        'limit' => 1,
    ];
    $result = sale_supabase_get('stores', $query);
    $fallback = sale_store_select_fallback($result, $query);
    if ($fallback !== null) {
        $result = $fallback;
    }
    if (is_wp_error($result)) {
        return $result;
    }
    return $result[0] ?? null;
}

/**
 * @return array<int, array<string, mixed>>|\WP_Error
 */
function sale_fetch_campaigns(?string $category = null, ?string $store_slug = null)
{
    $select_full = 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,updated_at,schedule_state,public_slug,description,faq,affiliate_url';
    $select_with_slug = 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,schedule_state,public_slug,description,faq';
    $select_plain = 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,schedule_state';

    $query = [
        'select' => $select_full,
        'order' => 'starts_at.asc',
    ];
    if ($category && $category !== 'all') {
        $query['store_category'] = 'eq.' . $category;
    }
    if ($store_slug) {
        $query['store_slug'] = 'eq.' . $store_slug;
    }

    $result = sale_supabase_get('v_published_campaigns', $query);
    if (is_wp_error($result) && strpos($result->get_error_message(), 'affiliate_url') !== false) {
        $query['select'] = str_replace(',affiliate_url', '', (string) $query['select']);
        $result = sale_supabase_get('v_published_campaigns', $query);
    }
    if (is_wp_error($result) && strpos($result->get_error_message(), 'updated_at') !== false) {
        $query['select'] = $select_with_slug;
        $result = sale_supabase_get('v_published_campaigns', $query);
    }
    if (is_wp_error($result) && strpos($result->get_error_message(), 'public_slug') !== false) {
        $query['select'] = $select_plain;
        $result = sale_supabase_get('v_published_campaigns', $query);
    }
    return $result;
}

/**
 * @return array<string, mixed>|null|\WP_Error
 */
function sale_fetch_campaign_by_public_slug(string $slug)
{
    $result = sale_supabase_get('v_published_campaigns', [
        'select' => 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,updated_at,schedule_state,public_slug,description,faq,affiliate_url',
        'public_slug' => 'eq.' . $slug,
        'limit' => 1,
    ]);
    if (is_wp_error($result) && strpos($result->get_error_message(), 'affiliate_url') !== false) {
        $result = sale_supabase_get('v_published_campaigns', [
            'select' => 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,updated_at,schedule_state,public_slug,description,faq',
            'public_slug' => 'eq.' . $slug,
            'limit' => 1,
        ]);
    }
    if (is_wp_error($result) && strpos($result->get_error_message(), 'updated_at') !== false) {
        $result = sale_supabase_get('v_published_campaigns', [
            'select' => 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,schedule_state,public_slug,description,faq',
            'public_slug' => 'eq.' . $slug,
            'limit' => 1,
        ]);
    }
    if (is_wp_error($result)) {
        return $result;
    }
    return $result[0] ?? null;
}

/**
 * @param array<int, array<string, mixed>> $campaigns
 * @return array{active: array<int, array<string, mixed>>, upcoming: array<int, array<string, mixed>>, ended: array<int, array<string, mixed>>}
 */
function sale_split_campaigns(array $campaigns): array
{
    $out = ['active' => [], 'upcoming' => [], 'ended' => []];
    foreach ($campaigns as $campaign) {
        $state = $campaign['schedule_state'] ?? '';
        if ($state === 'active') {
            $out['active'][] = $campaign;
        } elseif ($state === 'upcoming') {
            $out['upcoming'][] = $campaign;
        } else {
            $out['ended'][] = $campaign;
        }
    }
    return $out;
}

/**
 * 指定月に期間が重なるキャンペーン。
 *
 * @return array<int, array<string, mixed>>|\WP_Error
 */
function sale_fetch_campaigns_for_month(int $year, int $month, ?string $category = null)
{
    try {
        $start = new DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month), new DateTimeZone('Asia/Tokyo'));
        $end = $start->modify('first day of next month');
    } catch (Exception $e) {
        return new WP_Error('sale_month', '月の指定が不正です');
    }

    $startUtc = $start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    $endUtc = $end->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');

    // 期間が月と交差: starts_at < month_end AND ends_at > month_start
    $query = [
        'select' => 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,updated_at,schedule_state,public_slug,description,faq,affiliate_url',
        'starts_at' => 'lt.' . $endUtc,
        'ends_at' => 'gt.' . $startUtc,
        'order' => 'starts_at.asc',
    ];
    if ($category && $category !== 'all') {
        $query['store_category'] = 'eq.' . $category;
    }

    $result = sale_supabase_get('v_published_campaigns', $query);
    if (is_wp_error($result) && strpos($result->get_error_message(), 'affiliate_url') !== false) {
        $query['select'] = str_replace(',affiliate_url', '', (string) $query['select']);
        $result = sale_supabase_get('v_published_campaigns', $query);
    }
    if (is_wp_error($result) && strpos($result->get_error_message(), 'updated_at') !== false) {
        $query['select'] = 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,schedule_state,public_slug,description,faq';
        $result = sale_supabase_get('v_published_campaigns', $query);
    }
    if (is_wp_error($result) && strpos($result->get_error_message(), 'public_slug') !== false) {
        $query['select'] = 'id,store_id,store_slug,store_name,store_category,title,summary,starts_at,ends_at,ends_at_estimated,detail_url,starts_time_known,ends_time_known,published_at,schedule_state';
        $result = sale_supabase_get('v_published_campaigns', $query);
    }
    return $result;
}

function sale_cache_purge_secret(): string
{
    if (defined('SALE_CACHE_PURGE_SECRET') && SALE_CACHE_PURGE_SECRET) {
        return (string) SALE_CACHE_PURGE_SECRET;
    }
    return sale_get_option('cache_purge_secret');
}

/** Supabase応答の一時保存だけを消す。ページ全体のキャッシュは対象外。 */
function sale_purge_supabase_cache(): int
{
    global $wpdb;
    $like = $wpdb->esc_like('_transient_sale_sb_') . '%';
    $names = $wpdb->get_col(
        $wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like)
    );
    $deleted = 0;
    foreach ($names as $name) {
        $key = substr((string) $name, strlen('_transient_'));
        if (delete_transient($key)) {
            $deleted++;
        }
    }
    return $deleted;
}

add_action('rest_api_init', static function () {
    register_rest_route('sale/v1', '/purge-cache', [
        'methods' => 'POST',
        'permission_callback' => static function (WP_REST_Request $request) {
            $secret = sale_cache_purge_secret();
            $given = (string) $request->get_header('x-sale-cache-secret');
            return $secret !== '' && $given !== '' && hash_equals($secret, $given);
        },
        'callback' => static function () {
            return [
                'ok' => true,
                'deleted' => sale_purge_supabase_cache(),
            ];
        },
    ]);
});

/**
 * 承認済みの「過去の開催時期・次回の開催予想」（シリーズごと）。
 * 管理画面で承認したものだけが、公開側（anon）から読める。
 *
 * @return array<int, array<string, mixed>>
 */
function sale_fetch_series_forecasts(string $store_id): array
{
    if ($store_id === '') {
        return [];
    }
    $result = sale_supabase_get('series_forecasts', [
        'select' => 'series_key,series_name,editions,forecast_text,forecast_short,target_year',
        'store_id' => 'eq.' . $store_id,
        'status' => 'eq.approved',
    ]);
    return is_wp_error($result) ? [] : $result;
}
