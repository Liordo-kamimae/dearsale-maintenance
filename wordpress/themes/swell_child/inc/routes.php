<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 動的ページのみ独自 rewrite。
 * about / privacy / contact / notes / calendar / stores 一覧は固定ページ。
 */
add_action('init', function () {
    add_rewrite_rule('^shops/([^/]+)/?$', 'index.php?sale_view=store&sale_store_slug=$matches[1]', 'top');
    add_rewrite_rule('^sales/([^/]+)/?$', 'index.php?sale_view=sale&sale_public_slug=$matches[1]', 'top');
});

add_filter('query_vars', function ($vars) {
    $vars[] = 'sale_view';
    $vars[] = 'sale_store_slug';
    $vars[] = 'sale_public_slug';
    // sale_cat / sale_tag は $_GET のみで読む（query_var 登録すると固定フロントが外れる）
    return $vars;
});

/**
 * WP 予約クエリ tag と衝突させない。
 * 旧 ?tag=レディース などが投稿タグ検索扱いになり 404 になるのを防ぐ。
 */
add_filter('request', function ($query_vars) {
    $legacy_tag = isset($_GET['tag']) ? sanitize_text_field(wp_unslash($_GET['tag'])) : '';
    $legacy_is_sale_tag = $legacy_tag !== ''
        && function_exists('sale_tag_labels')
        && (
            in_array($legacy_tag, sale_tag_labels(), true)
            || (function_exists('sale_tag_label_for_slug') && sale_tag_label_for_slug(sanitize_key($legacy_tag)) !== '')
        );

    if ($legacy_is_sale_tag) {
        unset($query_vars['tag'], $query_vars['tag_id']);
    }

    return $query_vars;
});

/**
 * カスタム rewrite をトップ扱いにしない（SWELL MV 対策）。
 * 実在する固定ページを page_id に載せ、body_class 等の $post null 警告を防ぐ。
 * テンプレ差し替えは sale_view 側の template_include が担当。
 */
add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query()) {
        return;
    }

    $view = $query->get('sale_view');
    if (!$view) {
        return;
    }

    $query->is_home = false;
    $query->is_front_page = false;
    $query->is_archive = false;
    $query->is_category = false;
    $query->is_tag = false;
    $query->is_tax = false;
    $query->is_search = false;
    $query->is_posts_page = false;
    $query->is_singular = true;
    $query->is_page = true;
    $query->is_single = false;
    $query->set('posts_per_page', 1);
    $query->set('post_type', 'page');

    $page_id = 0;
    if ($view === 'store') {
        $slug = (string) $query->get('sale_store_slug');
        if ($slug !== '') {
            $store_page = get_page_by_path('shops/' . $slug);
            if ($store_page instanceof WP_Post) {
                $page_id = (int) $store_page->ID;
            }
        }
        if ($page_id === 0) {
            $stores_page = get_page_by_path('shops');
            if ($stores_page instanceof WP_Post) {
                $page_id = (int) $stores_page->ID;
            }
        }
    } elseif ($view === 'sale') {
        $sale_list = get_page_by_path('sale-list');
        if ($sale_list instanceof WP_Post) {
            $page_id = (int) $sale_list->ID;
        }
    }

    if ($page_id > 0) {
        $query->set('page_id', $page_id);
    }
}, 1);

/**
 * カスタム view を 404 にしない。queried object が空ならフォールバック固定ページを載せる。
 */
add_action('wp', static function (): void {
    $view = (string) get_query_var('sale_view');
    if ($view === '') {
        return;
    }
    global $wp_query, $post;
    $wp_query->is_404 = false;
    $wp_query->is_page = true;
    $wp_query->is_singular = true;
    $wp_query->is_home = false;
    $wp_query->is_front_page = false;

    $current = $wp_query->get_queried_object();
    if (!($current instanceof WP_Post)) {
        $path = $view === 'store' ? 'shops' : 'sale-list';
        $fallback = get_page_by_path($path);
        if ($fallback instanceof WP_Post) {
            $wp_query->posts = [$fallback];
            $wp_query->post = $fallback;
            $wp_query->post_count = 1;
            $wp_query->found_posts = 1;
            $wp_query->queried_object = $fallback;
            $wp_query->queried_object_id = (int) $fallback->ID;
            $post = $fallback;
            setup_postdata($fallback);
        }
    }

    status_header(200);
}, 0);

add_filter('body_class', function ($classes) {
    if (!get_query_var('sale_view')) {
        return $classes;
    }

    $classes = array_values(array_diff($classes, ['home', 'blog', 'top']));
    $classes[] = 'page';
    $classes[] = 'sale-view';
    $view = get_query_var('sale_view');
    if ($view) {
        $classes[] = 'sale-view-' . sanitize_html_class((string) $view);
    }
    return $classes;
}, 20);

add_filter('document_title_parts', function ($parts) {
    $view = get_query_var('sale_view');
    // タイトル末尾のサイト名（WordPress のサイトタイトル設定は変えず、表示だけ「DEAR SALE.」にする）
    $parts['site'] = function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.';
    $brand = function_exists('sale_brand_name') ? sale_brand_name() : 'セールカレンダー';

    if ($view === 'store') {
        $slug = (string) get_query_var('sale_store_slug');
        $store = $slug && function_exists('sale_fetch_store_by_slug')
            ? sale_fetch_store_by_slug($slug)
            : null;
        if (is_array($store) && !empty($store['name'])) {
            $parts['title'] = '【' . wp_date('Y') . '年最新】' . (string) $store['name'] . 'のセールはいつ？開催中・次回予定一覧';
        } else {
            $parts['title'] = '店舗';
        }
    } elseif ($view === 'sale') {
        $slug = (string) get_query_var('sale_public_slug');
        $campaign = $slug && function_exists('sale_fetch_campaign_by_public_slug')
            ? sale_fetch_campaign_by_public_slug($slug)
            : null;
        if (is_array($campaign)) {
            $parts['title'] = function_exists('sale_detail_document_title')
                ? sale_detail_document_title($campaign)
                : trim((string) ($campaign['store_name'] ?? '') . ' ' . (string) ($campaign['title'] ?? '') . 'はいつ？');
        } else {
            $parts['title'] = 'セール詳細';
        }
    } elseif (is_front_page() || is_home()) {
        // タイトル全体をここで決める（末尾にサイト名を足さない）
        $parts['title'] = $brand . '｜セール・キャンペーン情報をひとつに';
        unset($parts['site'], $parts['tagline']);
    } elseif (is_page('sale-list')) {
        $parts['title'] = 'セール・キャンペーン一覧';
    } elseif (is_page('shops')) {
        $parts['title'] = '掲載ショップ一覧';
    } elseif (is_post_type_archive('info')) {
        $parts['title'] = 'お知らせ';
    } elseif (is_page('contact')) {
        $parts['title'] = 'お問い合わせ';
    } elseif (is_page('privacy')) {
        $parts['title'] = 'プライバシーポリシー';
    } elseif (is_page('terms')) {
        $parts['title'] = '利用規約';
    } elseif (is_page('about')) {
        // タイトル全体をここで決める（末尾にサイト名を足さない）
        $parts['title'] = $brand . ' について｜コンセプト・掲載基準';
        unset($parts['site'], $parts['tagline']);
    }

    return $parts;
});

add_filter('template_include', function ($template) {
    $view = get_query_var('sale_view');
    if (!$view) {
        return $template;
    }

    // store は store-pages.php 側（固定ページ概要の差し込み付き）
    if ($view !== 'sale') {
        return $template;
    }

    $custom = get_stylesheet_directory() . '/templates/sale.php';
    return file_exists($custom) ? $custom : $template;
});

/**
 * /shops/{slug}/ が固定ページ /shops/ の子扱いされ、canonical で TOP へ飛ばされるのを防ぐ。
 */
add_filter('redirect_canonical', static function ($redirect_url, $requested_url) {
    if (get_query_var('sale_view')) {
        return false;
    }
    return $redirect_url;
}, 10, 2);

/**
 * カレンダーは当面非公開（テンプレは残し、将来の再公開に備える）。
 */
add_action('template_redirect', static function (): void {
    if (!is_page('calendar')) {
        return;
    }
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    $template = get_query_template('404');
    if ($template) {
        include $template;
        exit;
    }
}, 1);

/**
 * サイト上から辿れないページ（投稿・カテゴリー・投稿者・日付別・検索・フィード・添付ページ）は 404 にする。
 * 固定ページ・お知らせ（info）・/shops/ /sales/ には影響しない。
 */
function sale_is_hidden_wp_view(): bool
{
    if ((string) get_query_var('sale_view') !== '') {
        return false;
    }
    return is_feed()
        || is_search()
        || is_author()
        || is_date()
        || is_category()
        || is_tag()
        || is_tax()
        || is_attachment()
        || (is_singular('post') || (is_single() && get_post_type() === 'post'));
}

add_action('template_redirect', static function (): void {
    if (is_admin() || !sale_is_hidden_wp_view()) {
        return;
    }
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    $template = get_query_template('404');
    if ($template) {
        include $template;
        exit;
    }
}, 1);

// <head> のフィード案内リンクを出さない
remove_action('wp_head', 'feed_links', 2);
remove_action('wp_head', 'feed_links_extra', 3);

// ログイン前は REST API でユーザー名を取得できないようにする（管理画面・ログイン中は従来どおり）
add_filter('rest_endpoints', static function (array $endpoints): array {
    if (is_user_logged_in()) {
        return $endpoints;
    }
    foreach (array_keys($endpoints) as $route) {
        if (strpos($route, '/wp/v2/users') === 0) {
            unset($endpoints[$route]);
        }
    }
    return $endpoints;
});

/**
 * テーマ更新後に rewrite を一度 flush（オプションで記録）。
 */
add_action('init', function () {
    $ver = defined('SALE_CHILD_VERSION') ? SALE_CHILD_VERSION : '0';
    if (get_option('sale_rewrite_version') === $ver) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('sale_rewrite_version', $ver);
}, 99);

// メールの差出人名：WordPress 既定の「WordPress」のままのときだけ、サイト名（大文字）に差し替える
add_filter('wp_mail_from_name', static function (string $name): string {
    if ($name !== 'WordPress') {
        return $name;
    }
    return strtoupper(function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE');
});

add_action('admin_post_nopriv_sale_contact', 'sale_handle_contact_form');
add_action('admin_post_sale_contact', 'sale_handle_contact_form');

function sale_handle_contact_form(): void
{
    if (!isset($_POST['sale_contact_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sale_contact_nonce'])), 'sale_contact')) {
        wp_safe_redirect(add_query_arg('contact', 'invalid', home_url('/contact/')));
        exit;
    }

    // honeypot
    if (!empty($_POST['sale_company'])) {
        wp_safe_redirect(add_query_arg('contact', 'sent', home_url('/contact/')));
        exit;
    }

    $type = sanitize_text_field(wp_unslash($_POST['sale_type'] ?? ''));
    $email = sanitize_email(wp_unslash($_POST['sale_email'] ?? ''));
    $body = sanitize_textarea_field(wp_unslash($_POST['sale_body'] ?? ''));

    if (!$email || !$body || empty($_POST['sale_consent'])) {
        wp_safe_redirect(add_query_arg('contact', 'invalid', home_url('/contact/')));
        exit;
    }

    $brand = function_exists('sale_brand_name') ? sale_brand_name() : 'セールカレンダー';
    $to = get_option('admin_email');
    $vars = [
        'brand' => $brand,
        'type' => $type,
        'email' => $email,
        'body' => $body,
        'site_url' => home_url('/'),
    ];
    // 件名・本文は管理画面（DEAR SALE設定）で編集できる
    $subject = sale_contact_template(sale_contact_option('contact_notify_subject'), $vars);
    $message = sale_contact_template(sale_contact_option('contact_notify_body'), $vars);
    $headers = ['Reply-To: ' . $email];

    $ok = wp_mail($to, $subject, $message, $headers);

    if ($ok && function_exists('sale_contact_option') && sale_contact_option('contact_autoreply', '1') === '1') {
        $auto_subject = sale_contact_template(sale_contact_option('contact_autoreply_subject'), $vars);
        $auto_body = sale_contact_template(sale_contact_option('contact_autoreply_body'), $vars);
        $auto_headers = ['Content-Type: text/plain; charset=UTF-8'];
        // 管理者への通知が成功したときだけ自動返信（失敗時に誤って送らない）
        wp_mail($email, $auto_subject, $auto_body, $auto_headers);
    }

    wp_safe_redirect(add_query_arg('contact', $ok ? 'sent' : 'error', home_url('/contact/')));
    exit;
}
