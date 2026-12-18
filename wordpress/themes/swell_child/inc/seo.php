<?php

if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_head', function () {
    $desc = sale_meta_description();
    if ($desc) {
        echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
    }
}, 2);

/**
 * OGP / Twitter カード（SWELL はこのサイトの構成では OGP を出さないため、子テーマで出す）。
 * 画像は assets/ogp.jpg（1200×630）。タイトル・説明は <title> / meta description と同じ。
 */
add_action('wp_head', function () {
    $title = function_exists('wp_get_document_title') ? wp_get_document_title() : '';
    $desc = sale_meta_description();
    $path = strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
    $url = home_url($path !== false && $path !== '' ? $path : '/');
    if ((string) get_query_var('sale_view') === 'sale' && function_exists('sale_current_sale_url') && sale_current_sale_url() !== '') {
        $url = sale_current_sale_url();
    }
    $image = get_stylesheet_directory_uri() . '/assets/ogp.jpg';
    $image_alt = sale_ogp_image_alt();
    $tags = [
        ['property', 'og:locale', 'ja_JP'],
        ['property', 'og:type', (is_front_page() || is_home()) ? 'website' : 'article'],
        ['property', 'og:site_name', function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.'],
        ['property', 'og:title', $title],
        ['property', 'og:description', $desc],
        ['property', 'og:url', $url],
        ['property', 'og:image', $image],
        ['property', 'og:image:width', '1200'],
        ['property', 'og:image:height', '630'],
        ['property', 'og:image:alt', $image_alt],
        ['name', 'twitter:card', 'summary_large_image'],
        ['name', 'twitter:title', $title],
        ['name', 'twitter:description', $desc],
        ['name', 'twitter:image', $image],
        ['name', 'twitter:image:alt', $image_alt],
    ];
    foreach ($tags as [$attr, $key, $value]) {
        if ((string) $value === '') {
            continue;
        }
        echo '<meta ' . $attr . '="' . esc_attr($key) . '" content="' . esc_attr((string) $value) . '" />' . "\n";
    }
}, 3);

/** OGP 画像（assets/ogp.jpg）の代替テキスト。 */
function sale_ogp_image_alt(): string
{
    $brand = function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.';
    return $brand . ' のロゴ「ALL SALES, ONE PLACE」';
}

function sale_meta_description(): string
{
    $view = (string) get_query_var('sale_view');
    // セール詳細は固定ページ sale-list をクエリに載せているため、is_page('sale-list') より先に判定する
    if ($view === 'sale') {
        $c = sale_current_campaign();
        if (is_array($c)) {
            return function_exists('sale_detail_meta_description')
                ? sale_detail_meta_description($c)
                : trim((string) ($c['store_name'] ?? '') . '「' . (string) ($c['title'] ?? '') . '」の開催期間: ' . sale_format_campaign_range($c));
        }
        return '';
    }
    // ショップ詳細は固定ページ shops の下で表示されるため、is_page('shops') より先に判定する
    if ($view === 'store') {
        $slug = (string) get_query_var('sale_store_slug');
        // shops/<slug> の固定ページの抜粋を meta description 専用に使う（ページ上部の文章には出さない）
        $store_page = ($slug !== '' && function_exists('sale_store_wp_page')) ? sale_store_wp_page($slug) : null;
        if ($store_page) {
            $excerpt = trim(wp_strip_all_tags((string) $store_page->post_excerpt));
            if ($excerpt !== '') {
                return $excerpt;
            }
        }
        $store = $slug ? sale_fetch_store_by_slug($slug) : null;
        if (is_array($store) && !empty($store['name'])) {
            return (string) $store['name'] . 'のセール日程・開催中・次回・過去のまとめ。';
        }
        return '';
    }
    if (is_singular('info') || is_post_type_archive('info')) {
        return sale_info_meta_description();
    }
    if (is_page('about')) {
        $brand = function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.';
        return $brand . '（ディアセール）は、ファッション・コスメ・雑貨など人気ショップのセール＆キャンペーン日程をひとつにまとめたポータルサイトです。サイトへの想いや掲載基準、情報の収集方針についてご紹介します。';
    }
    if (is_page('terms')) {
        return (function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.') . ' の利用条件や掲載情報の取り扱い、外部リンク、禁止事項、免責事項など、サービスをご利用いただく際の規約をご案内します。';
    }
    if (is_page('privacy')) {
        return (function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.') . ' における個人情報の取り扱いや、Cookie・アクセス解析ツール・広告配信に関するプライバシーポリシーをご案内します。';
    }
    if (is_page('contact')) {
        return '掲載情報の誤りや修正のご依頼、ショップの掲載に関するご相談など、' . (function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.') . ' へのお問い合わせはこちらから。';
    }
    if (is_page('sale-list')) {
        return 'いま開催中のセールやキャンペーン、これから始まる予定の情報を一覧でチェック。ショップやカテゴリ、タグから気になるお得な情報を探せます。';
    }
    if (is_page('shops')) {
        return (function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.') . ' に掲載しているショップを一覧で紹介。各ショップの開催中・開催予定のセール情報や、過去の開催履歴を確認できます。';
    }
    if (is_singular('page') && !is_front_page()) {
        $excerpt = get_the_excerpt();
        if (is_string($excerpt) && trim($excerpt) !== '' && in_array(get_post_field('post_name', get_post()), ['notes', 'how-to-use', 'mega-ec-sales', 'korea-fashion-beauty', 'about', 'privacy', 'contact', 'sale-list', 'shops'], true)) {
            return wp_strip_all_tags($excerpt);
        }
    }
    if (is_front_page() || is_home()) {
        return (function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.') . ' は、さまざまなショップのセール・キャンペーン情報をひとつに集めた情報サイト。開催中・開催予定のお得な情報を一覧でチェックできます。お気に入りのショップの買いどきを、もっとスマートに。';
    }
    return '';
}

/** セール詳細ページで表示中のセール（取得結果はリクエスト内で使い回す）。 */
function sale_current_campaign(): ?array
{
    static $cache = [];
    $slug = (string) get_query_var('sale_public_slug');
    if ($slug === '' || !function_exists('sale_fetch_campaign_by_public_slug')) {
        return null;
    }
    if (!array_key_exists($slug, $cache)) {
        $c = sale_fetch_campaign_by_public_slug($slug);
        $cache[$slug] = is_array($c) ? $c : null;
    }
    return $cache[$slug];
}

/** セール詳細ページの正規URL。 */
function sale_current_sale_url(): string
{
    $slug = (string) get_query_var('sale_public_slug');
    return $slug !== '' ? home_url('/sales/' . rawurlencode($slug) . '/') : '';
}

/**
 * セール詳細は固定ページ sale-list をクエリに載せているため、
 * canonical と SWELL の JSON-LD（WebPage / Article）が /sale-list/ になる。セール自身のURLに直す。
 */
add_filter('get_canonical_url', static function ($url) {
    if ((string) get_query_var('sale_view') === 'sale') {
        $own = sale_current_sale_url();
        return $own !== '' ? $own : $url;
    }
    return $url;
}, 20);

/**
 * 薄い・重複しやすいセール詳細: 終了済み・最新の開催ではない・紹介文が空。
 * 検索結果には出さず（noindex）、内部リンクだけ生かす（follow）。紹介文が承認されると自動で戻る。
 */
function sale_detail_is_thin(array $c, bool $is_latest): bool
{
    return sale_detail_state($c) === 'ended'
        && !$is_latest
        && trim((string) ($c['description'] ?? '')) === '';
}

add_filter('wp_robots', static function (array $robots): array {
    if ((string) get_query_var('sale_view') !== 'sale') {
        return $robots;
    }
    $c = sale_current_campaign();
    if (is_array($c) && sale_detail_is_thin($c, sale_detail_series($c)['latest'])) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
    }
    return $robots;
});

add_filter('swell_json_ld', static function ($lds) {
    if ((string) get_query_var('sale_view') !== 'sale' || !is_array($lds)) {
        return $lds;
    }
    unset($lds['Article']);
    $own = sale_current_sale_url();
    $c = sale_current_campaign();
    if ($own !== '' && is_array($c)) {
        $lds['WebPage'] = array_filter([
            '@type' => 'WebPage',
            '@id' => $own,
            'url' => $own,
            'name' => function_exists('sale_detail_document_title') ? sale_detail_document_title($c) : (string) ($c['title'] ?? ''),
            'description' => sale_meta_description(),
            'isPartOf' => ['@id' => home_url('/#website')],
            'publisher' => ['@id' => home_url('/#organization')],
        ]);
    }
    return $lds;
}, 20);

/** 構造化データ（Organization / WebSite）のサイト名を、WordPress のサイトタイトルではなく sale_brand_name() にする。 */
add_filter('swell_json_ld', static function ($lds) {
    if (!is_array($lds) || !function_exists('sale_brand_name')) {
        return $lds;
    }
    foreach (['Organization', 'WebSite'] as $type) {
        if (isset($lds[$type]) && is_array($lds[$type])) {
            $lds[$type]['name'] = sale_brand_name();
        }
    }
    return $lds;
}, 25);

/** 構造化データの Article の画像を、SWELL の既定画像（no_img.png）ではなく OGP 画像にする。 */
add_filter('swell_json_ld', static function ($lds) {
    if (!is_array($lds) || !isset($lds['Article']) || !is_array($lds['Article'])) {
        return $lds;
    }
    $lds['Article']['image'] = [
        '@type' => 'ImageObject',
        'url' => get_stylesheet_directory_uri() . '/assets/ogp.jpg',
        'width' => 1200,
        'height' => 630,
    ];
    return $lds;
}, 25);

/** お知らせ一覧（/info/）にも canonical を出す（コアは単一ページにしか出さない）。ページ送り中はそのページのURL。 */
add_action('wp_head', static function (): void {
    if (!is_post_type_archive('info')) {
        return;
    }
    $paged = max(1, (int) get_query_var('paged'));
    $url = $paged > 1 ? get_pagenum_link($paged) : get_post_type_archive_link('info');
    if (is_string($url) && $url !== '') {
        echo '<link rel="canonical" href="' . esc_url($url) . '" />' . "\n";
    }
}, 2);

/** ABOUT：構造化データの名前・説明を、title / meta description と同じ内容にする。 */
add_filter('swell_json_ld', static function ($lds) {
    if (!is_page('about') || (string) get_query_var('sale_view') !== '' || !is_array($lds)) {
        return $lds;
    }
    $title = wp_get_document_title();
    $desc = sale_meta_description();
    if (isset($lds['WebPage']) && is_array($lds['WebPage'])) {
        $lds['WebPage']['name'] = $title;
        $lds['WebPage']['description'] = $desc;
    }
    if (isset($lds['Article']) && is_array($lds['Article'])) {
        $lds['Article']['headline'] = $title;
        $lds['Article']['description'] = $desc;
    }
    return $lds;
}, 30);

/**
 * 動的URLをコアサイトマップへ追加（WP本体に sitemap provider がある場合のみ）。
 */
add_action('init', function () {
    if (!function_exists('wp_register_sitemap_provider') || !class_exists('WP_Sitemaps_Provider', false)) {
        return;
    }

    if (!class_exists('Sale_Sitemap_Provider', false)) {
        class Sale_Sitemap_Provider extends WP_Sitemaps_Provider
        {
            public function __construct()
            {
                $this->name = 'sale';
                $this->object_type = 'sale';
            }

            public function get_object_subtypes()
            {
                return [];
            }

            public function get_max_num_pages($object_subtype = '')
            {
                return 1;
            }

            public function get_url_list($page_num, $object_subtype = '')
            {
                $urls = [
                    ['loc' => home_url('/')],
                    ['loc' => home_url('/sale-list/')],
                    ['loc' => home_url('/shops/')],
                    ['loc' => home_url('/about/')],
                    ['loc' => home_url('/privacy/')],
                    ['loc' => home_url('/terms/')],
                    ['loc' => home_url('/contact/')],
                    ['loc' => home_url('/info/')],
                ];

                // お知らせ（/info/{投稿ID}/）。固定ページ・お知らせはこの 1 本にまとめる（コア標準のサイトマップは下で無効化）。
                $infos = get_posts([
                    'post_type' => 'info',
                    'post_status' => 'publish',
                    'numberposts' => 500,
                    'orderby' => 'date',
                    'order' => 'DESC',
                ]);
                foreach ($infos as $info) {
                    $entry = ['loc' => home_url('/info/' . (int) $info->ID . '/')];
                    $mod = get_post_modified_time('c', true, $info);
                    if (is_string($mod) && $mod !== '') {
                        $entry['lastmod'] = $mod;
                    }
                    $urls[] = $entry;
                }

                // 一覧系ページの lastmod 用に、配下ページの最新更新時刻（ts と元の文字列）を集める
                $max_shop = 0;
                $max_sale = 0;

                if (function_exists('sale_fetch_stores')) {
                    $stores = sale_fetch_stores(null);
                    if (is_array($stores)) {
                        // ショップ一覧の取得結果には updated_at が含まれないため、lastmod 用に別途取得する
                        $store_upd = [];
                        if (function_exists('sale_supabase_get')) {
                            $su = sale_supabase_get('stores', ['select' => 'slug,updated_at', 'is_active' => 'eq.true']);
                            if (is_array($su)) {
                                foreach ($su as $r) {
                                    $store_upd[(string) ($r['slug'] ?? '')] = (string) ($r['updated_at'] ?? '');
                                }
                            }
                        }
                        foreach ($stores as $store) {
                            if (empty($store['slug'])) {
                                continue;
                            }
                            $entry = ['loc' => home_url('/shops/' . rawurlencode((string) $store['slug']) . '/')];
                            $mod = sale_detail_dt((string) ($store['updated_at'] ?? $store_upd[(string) $store['slug']] ?? ''));
                            if ($mod) {
                                $entry['lastmod'] = $mod->format('c');
                                $max_shop = max($max_shop, $mod->getTimestamp());
                            }
                            $urls[] = $entry;
                        }
                    }
                }

                if (function_exists('sale_fetch_campaigns')) {
                    $campaigns = sale_fetch_campaigns(null);
                    if (is_array($campaigns)) {
                        // シリーズごとの最新開始日（最新の開催かどうかの判定用）
                        $latest = [];
                        foreach ($campaigns as $c) {
                            $k = sale_detail_series_key($c);
                            $latest[$k] = max($latest[$k] ?? 0, sale_detail_ts($c));
                        }
                        // 同一の updated_at が大量のセールに入っている値は一括更新の跡で、実際の更新日ではないので lastmod に使わない
                        $upd_count = [];
                        foreach ($campaigns as $c) {
                            $u = (string) ($c['updated_at'] ?? '');
                            if ($u !== '') {
                                $upd_count[$u] = ($upd_count[$u] ?? 0) + 1;
                            }
                        }
                        foreach ($campaigns as $c) {
                            if (empty($c['public_slug'])) {
                                continue;
                            }
                            $is_latest = sale_detail_ts($c) >= ($latest[sale_detail_series_key($c)] ?? 0);
                            if (sale_detail_is_thin($c, $is_latest)) {
                                continue;
                            }
                            $entry = ['loc' => home_url('/sales/' . rawurlencode((string) $c['public_slug']) . '/')];
                            $mod = sale_detail_dt((string) ($c['updated_at'] ?? ''));
                            if ($mod && ($upd_count[(string) ($c['updated_at'] ?? '')] ?? 0) < 20) {
                                $entry['lastmod'] = $mod->format('c');
                                $max_sale = max($max_sale, $mod->getTimestamp());
                            }
                            $urls[] = $entry;
                        }
                    }
                }

                // 一覧系ページ（トップ・セール一覧・ショップ一覧・お知らせ一覧）は配下ページの最新更新に合わせる
                $max_info = 0;
                foreach ($infos as $info) {
                    $max_info = max($max_info, (int) get_post_modified_time('U', true, $info));
                }
                $list_mod = [
                    home_url('/') => $max_sale,
                    home_url('/sale-list/') => $max_sale,
                    home_url('/shops/') => $max_shop,
                    home_url('/info/') => $max_info,
                ];
                foreach ($urls as $i => $entry) {
                    if (!isset($entry['lastmod']) && !empty($list_mod[$entry['loc']])) {
                        $urls[$i]['lastmod'] = gmdate('c', (int) $list_mod[$entry['loc']]);
                    }
                }

                // 同じ URL が重ならないようにする
                $seen = [];
                $unique = [];
                foreach ($urls as $entry) {
                    if (isset($seen[$entry['loc']])) {
                        continue;
                    }
                    $seen[$entry['loc']] = true;
                    $unique[] = $entry;
                }

                return $unique;
            }
        }
    }

    wp_register_sitemap_provider('sale', new Sale_Sitemap_Provider());
}, 20);

/**
 * コア標準のサイトマップ（固定ページ・投稿・カテゴリー・投稿者）は出さない。
 * 載せたい URL はすべて上の 'sale' プロバイダに入れてあるので、同じ URL が2本に重複しないようにする。
 */
add_filter('wp_sitemaps_add_provider', static function ($provider, $name) {
    if (in_array((string) $name, ['posts', 'taxonomies', 'users'], true)) {
        return false;
    }
    return $provider;
}, 10, 2);
