<?php
// WordPress 最小代用品。子テーマ(swell_child)をそのまま静的HTML出力に使うためのもの。
define('ABSPATH', __DIR__ . '/');
date_default_timezone_set('UTC'); // WordPress と同じく PHP の既定は UTC（日本時間は wp_date 等で扱う）
foreach (['MINUTE_IN_SECONDS'=>60,'HOUR_IN_SECONDS'=>3600,'DAY_IN_SECONDS'=>86400,'WEEK_IN_SECONDS'=>604800] as $k=>$v) define($k,$v);
define('THEME_DIR', realpath(__DIR__ . '/../wordpress/themes/swell_child'));
$GLOBALS['__hooks'] = [];
$GLOBALS['__qv'] = [];
$GLOBALS['__ctx'] = ['front' => false, 'page' => '', 'status' => 200, 'title' => '', 'type' => ''];
$GLOBALS['__styles'] = [];

class WP_Error {
    public $code; public $msg;
    function __construct($c = '', $m = '') { $this->code = $c; $this->msg = $m; }
    function get_error_message() { return $this->msg; }
    function get_error_code() { return $this->code; }
}
class WP_Post {
    public $ID = 0; public $post_content = ''; public $post_excerpt = ''; public $post_name = ''; public $post_title = ''; public $post_type = 'page'; public $post_status = 'publish'; public $post_parent = 0; public $post_modified_gmt = ''; public $post_date = ''; public $post_modified = '';
}
class WP_Customize_Manager {}
class SWELL_Theme { static function get_setting($k = null) { return $k === null ? [] : ""; } static function is_use($k) { return false; } static function get_parts() {} }

function is_wp_error($x) { return $x instanceof WP_Error; }
function __wp_base(): string { return rtrim(getenv('SITE_BASE') ?: 'https://dearsale.com', '/'); }
function home_url($p = '') { return __wp_base() . ($p === '' ? '' : '/' . ltrim($p, '/')); }
function site_url($p = '') { return home_url($p); }
function get_stylesheet_directory() { return THEME_DIR; }
function get_stylesheet_directory_uri() { return __wp_base() . '/wp-content/themes/swell_child'; }
function get_template_directory() { return THEME_DIR; }
function plugins_url() { return ''; }

// hooks
function add_action($t, $f, $p = 10, $a = 1) { $GLOBALS['__hooks'][$t][$p][] = [$f, $a]; }
function add_filter($t, $f, $p = 10, $a = 1) { add_action($t, $f, $p, $a); }
function has_filter($t) { return !empty($GLOBALS['__hooks'][$t]); }
function remove_action() {}
function remove_filter() {}
function apply_filters($t, $v, ...$args) {
    $h = $GLOBALS['__hooks'][$t] ?? [];
    ksort($h);
    foreach ($h as $list) foreach ($list as [$f, $n]) $v = $f(...array_slice(array_merge([$v], $args), 0, max(1, $n)));
    return $v;
}
function do_action($t, ...$args) {
    $h = $GLOBALS['__hooks'][$t] ?? [];
    ksort($h);
    foreach ($h as $list) foreach ($list as [$f, $n]) $f(...array_slice($args, 0, $n));
}
function __return_true() { return true; }

// escaping
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_textarea($s) { return esc_html($s); }
function esc_url($u) { $u = trim((string) $u); if ($u === '') return ''; if (preg_match('#^(javascript|data):#i', $u)) return ''; return htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); }
function esc_url_raw($u) { return trim((string) $u); }
function esc_js($s) { return addslashes((string) $s); }
function esc_html__($s) { return esc_html($s); }
function __($s) { return $s; }
function _e($s) { echo $s; }
function esc_html_e($s) { echo esc_html($s); }
function tag_escape($t) { return preg_replace('/[^a-z0-9_:-]/i', '', (string) $t); }
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function sanitize_key($s) { return strtolower(preg_replace('/[^a-z0-9_\-]/i', '', (string) $s)); }
function sanitize_html_class($s) { return preg_replace('/[^A-Za-z0-9_-]/', '', (string) $s); }
function sanitize_title($s) { return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string) $s), '-')); }
function wp_unslash($s) { return $s; }
function absint($n) { return abs((int) $n); }
function wp_strip_all_tags($s) { return trim(strip_tags(preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $s))); }
function wp_kses_post($s) { return $s; }
function wp_kses($s) { return $s; }
function wp_json_encode($v, $f = 0) { return json_encode($v, $f); }
function wpautop($s) {
    $s = trim(str_replace(["\r\n", "\r"], "\n", (string) $s));
    if ($s === '') return '';
    $out = '';
    foreach (preg_split('/\n\s*\n/', $s) as $p) $out .= '<p>' . nl2br(trim($p), false) . "</p>\n";
    return $out;
}
function add_query_arg($a, $b = null, $c = null) {
    if (is_array($a)) { $args = $a; $url = (string) $b; } else { $args = [$a => $b]; $url = (string) $c; }
    $frag = ''; if (($i = strpos($url, '#')) !== false) { $frag = substr($url, $i); $url = substr($url, 0, $i); }
    $q = ''; if (($i = strpos($url, '?')) !== false) { $q = substr($url, $i + 1); $url = substr($url, 0, $i); }
    parse_str($q, $cur);
    foreach ($args as $k => $v) { if ($v === false || $v === null) unset($cur[$k]); else $cur[$k] = $v; }
    $qs = http_build_query($cur, '', '&', PHP_QUERY_RFC3986);
    return $url . ($qs !== '' ? '?' . $qs : '') . $frag;
}
function remove_query_arg($k, $url = '') { return add_query_arg(array_fill_keys((array) $k, false), $url); }
function wp_date($f, $ts = null, $tz = null) { $d = new DateTime('@' . ($ts ?? time())); $d->setTimezone(new DateTimeZone('Asia/Tokyo')); return $d->format($f); }
function current_time($t, $gmt = 0) { return $t === 'timestamp' ? time() + 9 * 3600 : wp_date('Y-m-d H:i:s'); }
function wp_timezone() { return new DateTimeZone('Asia/Tokyo'); }
function wp_timezone_string() { return 'Asia/Tokyo'; }
function get_option($k, $d = false) {
    $o = ['sale_calendar_supabase_url' => getenv('SB_URL'), 'sale_calendar_supabase_anon_key' => getenv('SB_KEY'), 'sale_calendar_cache_ttl' => '0', 'sale_calendar_noindex' => '0', 'blogname' => 'DEAR SALE.', 'blogdescription' => ''];
    return $o[$k] ?? $d;
}
function update_option() { return true; }
function get_bloginfo($k = '') { return $k === 'name' ? 'DEAR SALE.' : ($k === 'language' ? 'ja' : ''); }
function get_transient($k) { return false; }
function set_transient() { return true; }
function delete_transient() { return true; }
function wp_remote_get($url, $a = []) {
    $h = []; foreach (($a['headers'] ?? []) as $k => $v) $h[] = "$k: $v";
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $h]);
    $body = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) { $e = curl_error($ch); return new WP_Error('http', $e); }
    return ['body' => $body, 'code' => $code];
}
function wp_remote_retrieve_response_code($r) { return $r['code']; }
function wp_remote_retrieve_body($r) { return $r['body']; }
function is_admin() { return false; }
function wp_doing_cron() { return false; }
function is_user_logged_in() { return false; }
function current_user_can() { return false; }
function is_customize_preview() { return false; }
function get_current_user_id() { return 0; }
function flush_rewrite_rules() {}
function add_rewrite_rule() {}
function register_post_type() {}
function register_setting() {}
function add_options_page() {}
function add_shortcode() {}
function add_theme_support() {}
function register_nav_menus() {}
function wp_enqueue_style($h, $src = '', $d = [], $v = null) { $GLOBALS['__styles'][$h] = $src; }
function wp_enqueue_script() {}
function wp_register_style() {}
function wp_register_script() {}
function wp_add_inline_style() {}
function wp_localize_script() {}
function wp_script_is() { return false; }
function wp_style_is() { return false; }
function apply_shortcodes($s) { return $s; }
function do_shortcode($s) {
    if (strpos($s, '[sale_contact_form]') !== false) {
        $m = getenv('CONTACT_EMAIL');
        $body = '<div class="sale-cal__empty"><p>現在、サーバー障害の影響でお問い合わせフォームを一時停止しています。</p>' . ($m ? '<p>お問い合わせは <a href="mailto:' . esc_attr($m) . '">' . esc_html($m) . '</a> までお願いします。</p>' : '<p>復旧までしばらくお待ちください。</p>') . '</div>';
        return str_replace('[sale_contact_form]', $body, $s);
    }
    return $s;
}
function has_nav_menu() { return false; }
function wp_nav_menu($a = []) { echo apply_filters('pre_wp_nav_menu', '', (object) $a); }
function get_search_query() { return ''; }
function is_search() { return false; }
function is_archive() { return false; }
function is_category() { return false; }
function is_tag() { return false; }
function is_single() { return false; }
function is_attachment() { return false; }
function is_paged() { return false; }
function is_feed() { return false; }
function is_preview() { return false; }
function is_robots() { return false; }
function is_embed() { return false; }
function post_type_exists() { return false; }
function wp_get_theme() { return new class { function get($k) { return '0'; } function __get($k) { return '0'; } }; }
function wp_get_attachment_image_url() { return ''; }
function get_post_ancestors() { return []; }
function get_post_type($p = null) { return 'page'; }
function sale_wp_stub_end() {}

// query context
function get_query_var($k, $d = '') { return $GLOBALS['__qv'][$k] ?? $d; }
function is_front_page() { return $GLOBALS['__ctx']['front']; }
function is_home() { return $GLOBALS['__ctx']['front']; }
function is_404() { return $GLOBALS['__ctx']['status'] === 404; }
function is_page($p = '') {
    $cur = $GLOBALS['__ctx']['page'];
    if ($cur === '') return false;
    if ($p === '' || $p === null) return true;
    return in_array($cur, (array) $p, true);
}
function is_singular($t = '') { $x = $GLOBALS['__ctx']['type']; return $t === '' ? $x !== '' : in_array($x, (array) $t, true); }
function is_post_type_archive($t = '') { return $GLOBALS['__ctx']['type'] === 'archive:info' && ($t === '' || in_array('info', (array) $t, true)); }
function status_header($c) { $GLOBALS['__ctx']['status'] = $c; }
function get_page_by_path($p) { return null; }
function get_post($p = null) { return $GLOBALS['__ctx']['post'] ?? null; }
function get_the_excerpt() { return ''; }
function get_post_field($f) { return $GLOBALS['__ctx']['page']; }
function get_pagenum_link($n = 1) { return home_url('/info/'); }
function get_post_type_archive_link() { return home_url('/info/'); }
function have_posts() { return false; }
function setup_postdata() {}
function body_class($c = '') { echo 'class="' . esc_attr(implode(' ', get_body_class())) . '"'; }
function get_body_class() {
    $x = $GLOBALS['__ctx'];
    $cl = ['page'];
    if ($x['front']) $cl = ['home', 'top', 'page'];
    $v = $GLOBALS['__qv']['sale_view'] ?? '';
    if ($v) $cl[] = 'sale-view sale-view-' . $v;
    if ($x['page']) $cl[] = 'page-' . $x['page'];
    return apply_filters('body_class', $cl);
}
function wp_get_document_title() {
    $parts = ['title' => $GLOBALS['__ctx']['title'], 'page' => '', 'tagline' => '', 'site' => 'DEAR SALE.'];
    $parts = apply_filters('document_title_parts', $parts);
    return implode('｜', array_filter($parts, fn($v) => (string) $v !== ''));
}
function get_canonical_url() {
    return apply_filters('get_canonical_url', home_url($GLOBALS['__ctx']['path'] ?? '/'));
}
function wp_robots() {
    // WordPress 本体と同じく max-image-preview:large を既定で出す。404 は noindex
    $r = ['max-image-preview' => 'large'];
    if (is_404()) $r = ['noindex' => true, 'follow' => true];
    $r = apply_filters('wp_robots', $r);
    $out = [];
    foreach ($r as $k => $v) { if ($v === true) $out[] = $k; elseif (is_string($v) && $v !== '') $out[] = $k . ':' . $v; }
    if ($out) echo '<meta name="robots" content="' . esc_attr(implode(', ', $out)) . '" />' . "\n";
}
function get_header() { include __DIR__ . '/header.php'; }
function get_footer() { include __DIR__ . '/footer.php'; }
function get_sidebar() { require THEME_DIR . '/sidebar.php'; }
function wp_head() {
    echo '<title>' . esc_html(wp_get_document_title()) . "</title>\n";
    if (!is_404() && !is_post_type_archive('info')) { // info 一覧の canonical は seo.php 側が出す
        echo '<link rel="canonical" href="' . esc_url(get_canonical_url()) . '" />' . "\n";
    }
    wp_robots();
    do_action('wp_head');
    // SWELL が出していた構造化データ（Organization / WebSite / WebPage）の代わり。テーマ側の swell_json_ld フィルタもそのまま通す
    $url = is_404() ? home_url('/') : get_canonical_url();
    $lds = [
        'Organization' => ['@type' => 'Organization', '@id' => home_url('/#organization'), 'name' => 'DEAR SALE.', 'url' => home_url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => get_stylesheet_directory_uri() . '/assets/ogp.jpg']],
        'WebSite' => ['@type' => 'WebSite', '@id' => home_url('/#website'), 'url' => home_url('/'), 'name' => 'DEAR SALE.', 'inLanguage' => 'ja',
            'publisher' => ['@id' => home_url('/#organization')],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => home_url('/sale-list/') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
        'WebPage' => ['@type' => 'WebPage', '@id' => $url, 'url' => $url, 'name' => wp_get_document_title(), 'inLanguage' => 'ja',
            'isPartOf' => ['@id' => home_url('/#website')], 'publisher' => ['@id' => home_url('/#organization')]],
    ];
    $lds = apply_filters('swell_json_ld', $lds);
    if (is_array($lds) && $lds) {
        $graph = [];
        foreach ($lds as $ld) { if (is_array($ld) && $ld) $graph[] = $ld; }
        echo '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
}
function wp_footer() { do_action('wp_footer'); }
function wp_body_open() { do_action('wp_body_open'); }
function language_attributes() { echo 'lang="ja"'; }
function get_language_attributes() { return 'lang="ja"'; }
function bloginfo($k) { echo get_bloginfo($k); }
function wp_parse_url($u, $c = -1) { return parse_url($u, $c); }
function wp_nonce_field() {}
function paginate_links() { return []; }
function sale_wp_stub_end2() {}
function get_theme_mod($k, $d = false) { return $d; }
$GLOBALS['wp_query'] = (object) ['posts' => []];
function get_queried_object() { return null; }
function get_queried_object_id() { return 0; }
function selected($a, $b = true, $e = true) { $r = ((string) $a === (string) $b) ? ' selected="selected"' : ''; if ($e) echo $r; return $r; }
function checked($a, $b = true, $e = true) { $r = ((string) $a === (string) $b) ? ' checked="checked"' : ''; if ($e) echo $r; return $r; }
function disabled($a, $b = true, $e = true) { $r = ((string) $a === (string) $b) ? ' disabled="disabled"' : ''; if ($e) echo $r; return $r; }

// ---- INFO（お知らせ）：static-site/info.json が元データ ----
function __info_posts(): array {
    static $posts = null;
    if ($posts !== null) return $posts;
    $posts = [];
    $rows = json_decode((string) @file_get_contents(__DIR__ . '/info.json'), true) ?: [];
    foreach ($rows as $r) {
        $p = new WP_Post();
        $p->ID = (int) $r['id']; $p->post_type = 'info'; $p->post_title = $r['title'];
        $p->post_content = $r['content']; $p->post_excerpt = $r['excerpt'] ?? '';
        $p->post_name = (string) $r['id']; $p->post_date = $r['date']; $p->post_modified = $r['modified'] ?? $r['date'];
        $posts[] = $p;
    }
    usort($posts, fn($a, $b) => strcmp($b->post_date, $a->post_date));
    return $posts;
}
function get_posts($a = []) {
    if (($a['post_type'] ?? '') !== 'info') return [];
    return array_slice(__info_posts(), 0, (int) ($a['numberposts'] ?? 5));
}
function get_post_time($f = 'U', $gmt = false, $p = null) {
    $p = $p ?: get_post();
    $d = new DateTime($p ? $p->post_date : 'now');
    return $f === 'c' ? $d->format('c') : (string) $d->getTimestamp();
}
function get_post_modified_time($f = 'U', $gmt = false, $p = null) {
    $p = $p ?: get_post();
    $d = new DateTime($p ? $p->post_modified : 'now');
    return $f === 'c' ? $d->format('c') : (string) $d->getTimestamp();
}
function get_the_title($i = 0) { if ($i instanceof WP_Post) return $i->post_title; $p = get_post(); return $p ? $p->post_title : $GLOBALS['__ctx']['title']; }
function get_the_ID() { $p = get_post(); return $p ? $p->ID : 0; }
function get_permalink($i = 0) { if ($i instanceof WP_Post) return home_url('/info/' . $i->ID . '/'); return home_url('/'); }
function the_post() {}
function the_content() { $p = get_post(); echo $p ? $p->post_content : ''; }
function strip_shortcodes($s) { return $s; }
