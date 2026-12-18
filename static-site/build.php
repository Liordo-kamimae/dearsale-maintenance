<?php
// 使い方: SB_URL=... SB_KEY=... SITE_BASE=https://dearsale.com php build.php [出力先]
require __DIR__ . '/shim.php';
$out = $argv[1] ?? __DIR__ . '/dist';
if (!getenv('SB_URL') || !getenv('SB_KEY')) { fwrite(STDERR, "SB_URL / SB_KEY が必要です\n"); exit(1); }

define('SALE_PER_PAGE', 100000);
error_reporting(E_ALL & ~E_WARNING);
require THEME_DIR . '/functions.php';
error_reporting(E_ALL);

// 出力先の中身を空にする（.git は残す）
function rrmdir($d, $top = true) { if (!is_dir($d)) return; foreach (scandir($d) as $f) { if ($f === '.' || $f === '..' || ($top && $f === '.git')) continue; $p = "$d/$f"; if (is_dir($p) && !is_link($p)) { rrmdir($p, false); rmdir($p); } else unlink($p); } }
function rcopy($s, $d) { @mkdir($d, 0777, true); foreach (scandir($s) as $f) { if ($f === '.' || $f === '..' || $f === '.DS_Store') continue; is_dir("$s/$f") ? rcopy("$s/$f", "$d/$f") : copy("$s/$f", "$d/$f"); } }

function render(string $path, array $ctx, array $qv, callable $body): string {
    $GLOBALS['__ctx'] = array_merge(['front' => false, 'page' => '', 'status' => 200, 'title' => '', 'type' => '', 'path' => $path], $ctx);
    $GLOBALS['__qv'] = $qv;
    $_SERVER['REQUEST_URI'] = $path;
    ob_start();
    $body();
    return ob_get_clean();
}
function write(string $out, string $path, string $html): void {
    $file = $out . rtrim($path, '/') . (substr($path, -1) === '/' || $path === '' ? '/index.html' : '');
    if ($path === '/') $file = $out . '/index.html';
    @mkdir(dirname($file), 0777, true);
    file_put_contents($file, $html);
}

add_filter('sale_parallax_image_url', fn() => home_url('/wp-content/themes/swell_child/assets/parallax.jpg'));
@mkdir($out, 0777, true);
rrmdir($out);
// 静的ファイル
rcopy(THEME_DIR . '/assets', $out . '/wp-content/themes/swell_child/assets');
copy(THEME_DIR . '/style.css', $out . '/wp-content/themes/swell_child/style.css');
copy(__DIR__ . '/static-search.js', $out . '/wp-content/themes/swell_child/static-search.js');
copy(__DIR__ . '/static-base.css', $out . '/wp-content/themes/swell_child/static-base.css');
copy(__DIR__ . '/static/parallax.jpg', $out . '/wp-content/themes/swell_child/assets/parallax.jpg');
foreach (glob(__DIR__ . '/static/*.txt') as $txt) copy($txt, $out . '/' . basename($txt)); // IndexNow のキーファイルなど、ルートに置く .txt
if (file_exists(__DIR__ . '/static/favicon.png')) copy(__DIR__ . '/static/favicon.png', $out . '/favicon.png');
touch($out . '/.nojekyll');
file_put_contents($out . '/CNAME', "dearsale.com\n");

$pages = [];  // path => lastmod
$T = THEME_DIR . '/templates/';

// トップ
write($out, '/', render('/', ['front' => true, 'title' => 'DEAR SALE.'], [], function () {
    sale_render_with_swell(function () { require THEME_DIR . '/parts/sale-home.php'; });
}));
// トップのメインビジュアル（SWELLのカスタマイザー設定の代わり）を、ヘッダー直後に差し込む
$f = $out . '/index.html';
$html = file_get_contents($f);
$uri = get_stylesheet_directory_uri();
$slides = '';
foreach (glob(THEME_DIR . '/assets/mv-sp/key-*.jpg') as $img) $slides .= '<img src="' . esc_url($uri . '/assets/mv-sp/' . basename($img)) . '" alt="" loading="lazy" decoding="async">';
ob_start(); sale_render_active_ticker(); $ticker = ob_get_clean();
$mv = $ticker . '<div id="main_visual" class="p-mainVisual"><div class="p-mainVisual__imgLayer"><video class="sale-mv-video" muted loop playsinline preload="auto" data-src="' . esc_url($uri . '/assets/key-visual.mp4') . '" aria-hidden="true" tabindex="-1"></video><div class="sale-mv-slides" aria-hidden="true">' . $slides . '</div>'
  . '<script>(function(){var v=document.currentScript.parentNode.querySelector("video.sale-mv-video");if(!v)return;var q=window.matchMedia("(min-width:561px)");function go(){if(!q.matches||v.getAttribute("src"))return;v.src=v.getAttribute("data-src");v.muted=true;var p=v.play();if(p&&p.catch)p.catch(function(){});}go();if(q.addEventListener)q.addEventListener("change",go);})();</script></div>'
  . '<div class="p-mainVisual__textLayer"><h1 class="p-mainVisual__slideTitle">ALL SALES,<br class="sale-mv-br">ONE PLACE.</h1><div class="p-mainVisual__slideText">ショップのセール・キャンペーン情報をひとつに。</div></div></div>';
$html = preg_replace('#(<div id="content" class="l-content">)#', $mv . '$1', $html, 1);
file_put_contents($f, $html);
$pages['/'] = null;

// 絞り込み用の data 属性（JS が使う）
$ALL_STORES = sale_fetch_stores(null);
$STORE_BY = []; foreach ($ALL_STORES as $st) $STORE_BY[$st['slug']] = $st;
$ALL_CAMPS = sale_filter_public_campaigns(sale_fetch_campaigns(null));
$CAMP_BY = []; foreach ($ALL_CAMPS as $cc) if (!empty($cc['public_slug'])) $CAMP_BY[$cc['public_slug']] = $cc;
function jst_date($iso) { if (!$iso) return ''; return (new DateTime($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'))->format('Y-m-d'); }
function da($arr) { $o = ''; foreach ($arr as $k => $v) $o .= ' data-' . $k . '="' . esc_attr($v) . '"'; return $o; }
function add_camp_data(string $html): string {
    global $CAMP_BY, $STORE_BY;
    return preg_replace_callback('#<li class="(sale-cal__result-bar is-([a-z]+))">(\s*<a [^>]*href="[^"]*/sales/([^/"]+)/")#', function ($m) use ($CAMP_BY, $STORE_BY) {
        $c = $CAMP_BY[rawurldecode($m[4])] ?? null; if (!$c) return $m[0];
        $st = $STORE_BY[$c['store_slug'] ?? ''] ?? [];
        $tags = function_exists('sale_store_tags') && $st ? sale_store_tags($st) : [];
        $sum = wp_strip_all_tags((string) ($c['summary'] ?? ''));
        $attrs = da([
            'state' => $m[2], 'store' => $c['store_slug'] ?? '', 'store-name' => $c['store_name'] ?? '', 'cat' => $c['store_category'] ?? '',
            'tags' => implode('|', array_map(fn($t) => ltrim((string) $t, '#'), $tags ?: [])),
            'title-blob' => ($c['title'] ?? '') . ' ' . $sum,
            'blob' => implode(' ', [$c['title'] ?? '', $sum, $c['store_name'] ?? '', $c['store_slug'] ?? '', sale_category_label($c['store_category'] ?? '')]),
            'start' => jst_date($c['starts_at'] ?? null), 'end' => empty($c['ends_at']) || !empty($c['ends_at_estimated']) ? '' : jst_date($c['ends_at']),
        ]);
        return '<li class="' . $m[1] . '"' . $attrs . '>' . $m[3];
    }, $html);
}
function add_store_data(string $html): string {
    global $STORE_BY;
    return preg_replace_callback('#<li>(\s*<a class="sale-cal__rows-link sale-cal__store-rows-link" href="[^"]*/shops/([^/"]+)/")#', function ($m) use ($STORE_BY) {
        $st = $STORE_BY[rawurldecode($m[2])] ?? null; if (!$st) return $m[0];
        $tags = function_exists('sale_store_tags') ? sale_store_tags($st) : [];
        return '<li' . da(['cat' => $st['category'] ?? '', 'name' => ($st['name'] ?? '') . ' ' . $st['slug'], 'tags' => implode('|', array_map(fn($t) => ltrim((string) $t, '#'), $tags ?: []))]) . '>' . $m[1];
    }, $html);
}
function add_search_js(string $html): string {
    return str_replace('</body>', '<script src="' . esc_url(get_stylesheet_directory_uri() . '/static-search.js') . '"></script></body>', $html);
}

// 固定ページ
foreach (['sale-list' => 'sale-list', 'shops' => 'stores', 'about' => 'about', 'contact' => 'contact', 'privacy' => 'privacy', 'terms' => 'terms'] as $slug => $tpl) {
    $path = "/$slug/";
    $_GET = $slug === 'sale-list' ? ['sf' => '1'] : [];
    $html = render($path, ['page' => $slug, 'title' => $slug], [], function () use ($T, $tpl) { require $T . $tpl . '.php'; });
    $_GET = [];
    if ($slug === 'sale-list') $html = add_search_js(add_camp_data($html));
    if ($slug === 'shops') $html = add_search_js(add_store_data($html));
    write($out, $path, $html);
    $pages[$path] = null;
}
// お知らせ（WPのDBにあったため静的版では空）
$GLOBALS['wp_query'] = (object) ['posts' => __info_posts()];
write($out, '/info/', render('/info/', ['type' => 'archive:info', 'title' => 'お知らせ'], [], function () use ($T) { require $T . 'info-archive.php'; }));
$pages['/info/'] = null;
foreach (__info_posts() as $ip) {
    $path = '/info/' . $ip->ID . '/';
    write($out, $path, render($path, ['type' => 'info', 'title' => $ip->post_title, 'post' => $ip], [], function () use ($T) { require $T . 'info-single.php'; }));
    $pages[$path] = substr($ip->post_modified, 0, 10);
}

// ショップ
$stores = sale_fetch_stores(null);
if (is_wp_error($stores)) { fwrite(STDERR, 'stores: ' . $stores->get_error_message() . "\n"); exit(1); }
// ショップ一覧の取得には updated_at が含まれないため、サイトマップの lastmod 用に別途取得する
$store_upd = [];
$su = sale_supabase_get('stores', ['select' => 'slug,updated_at', 'is_active' => 'eq.true']);
if (!is_wp_error($su)) foreach ($su as $r) { $store_upd[(string) $r['slug']] = $r['updated_at'] ?? null; }
foreach ($stores as $s) {
    $slug = (string) $s['slug'];
    $s['updated_at'] = $s['updated_at'] ?? ($store_upd[$slug] ?? null);
    $path = '/shops/' . rawurlencode($slug) . '/';
    write($out, $path, render($path, ['page' => 'shops', 'title' => $s['name']], ['sale_view' => 'store', 'sale_store_slug' => $slug], function () use ($T) { require $T . 'store.php'; }));
    $pages[$path] = $s['updated_at'] ?? null;
}
// セール
$camps = sale_fetch_campaigns(null);
if (is_wp_error($camps)) { fwrite(STDERR, 'campaigns: ' . $camps->get_error_message() . "\n"); exit(1); }
$n = 0;
// サイトマップ用: シリーズごとの最新開始日（seo.php の Sale_Sitemap_Provider と同じ判定）
$latest = [];
foreach ($camps as $c) { $k = sale_detail_series_key($c); $latest[$k] = max($latest[$k] ?? 0, sale_detail_ts($c)); }
// 一括更新（同一の updated_at が大量のセールに入っている）の値は、実際の更新日ではないので lastmod に使わない
$upd_count = [];
foreach ($camps as $c) { $u = (string) ($c['updated_at'] ?? ''); if ($u !== '') $upd_count[$u] = ($upd_count[$u] ?? 0) + 1; }
$BULK_MIN = 20;
$seen_sale = [];
foreach ($camps as $c) {
    $slug = (string) ($c['public_slug'] ?? '');
    if ($slug === '' || isset($seen_sale[$slug])) continue;
    $seen_sale[$slug] = true;
    if ($slug === '') continue;
    $path = '/sales/' . rawurlencode($slug) . '/';
    write($out, $path, render($path, ['page' => 'sale-list', 'title' => $c['title']], ['sale_view' => 'sale', 'sale_public_slug' => $slug], function () use ($T) { require $T . 'sale.php'; }));
    $is_latest = sale_detail_ts($c) >= ($latest[sale_detail_series_key($c)] ?? 0);
    if (!sale_detail_is_thin($c, $is_latest)) $pages[$path] = (($upd_count[(string) ($c['updated_at'] ?? '')] ?? 0) >= $BULK_MIN) ? null : ($c['updated_at'] ?? null); // 薄いページ（noindex）はサイトマップに載せない
    $n++;
}

// 404
file_put_contents($out . '/404.html', render('/404/', ['status' => 404, 'title' => 'ページが見つかりません'], [], function () {
    require THEME_DIR . '/404.php';
}));

// sitemap / robots
$sm = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
// lastmod は W3C Datetime（時刻つき）で出す。日付だけ・時刻なしの値は日付のまま。
$lm_fmt = function ($v) {
    if (!$v) return '';
    $t = strtotime((string) $v);
    if ($t === false) return '';
    return strlen((string) $v) > 10 ? gmdate('Y-m-d\\TH:i:s\\Z', $t) : gmdate('Y-m-d', $t);
};
// 一覧系ページ（トップ・セール一覧・ショップ一覧・お知らせ一覧）は中身の最新更新に合わせる
$lm_ts = function ($prefix) use ($pages, $lm_fmt) {
    $max = 0; $raw = '';
    foreach ($pages as $p => $lm) { if ($lm && strpos($p, $prefix) === 0 && (int) strtotime((string) $lm) >= $max) { $max = (int) strtotime((string) $lm); $raw = (string) $lm; } }
    return $raw;
};
$pages['/sale-list/'] = $lm_ts('/sales/') ?: null;
$pages['/shops/'] = $lm_ts('/shops/') ?: null;
$pages['/info/'] = $lm_ts('/info/') ?: null;
$pages['/'] = $lm_ts('/sales/') ?: null;
foreach ($pages as $p => $lm) {
    $f = $lm_fmt($lm);
    $sm .= '<url><loc>' . htmlspecialchars(home_url($p)) . '</loc>' . ($f ? '<lastmod>' . $f . '</lastmod>' : '') . "</url>\n";
}
file_put_contents($out . '/sitemap.xml', $sm . "</urlset>\n");
// WordPress のサイトマップ URL（Search Console 登録済みの可能性）にも同じものを置く
file_put_contents($out . '/wp-sitemap.xml', $sm . "</urlset>\n");
file_put_contents($out . '/robots.txt', "User-agent: *\nAllow: /\n\nSitemap: " . home_url('/wp-sitemap.xml') . "\n");
// AdSense の ads.txt（WordPress 側と同じ運営者 ID）
if (defined('SALE_ADSENSE_CLIENT_ID')) file_put_contents($out . '/ads.txt', 'google.com, ' . preg_replace('/^ca-/', '', SALE_ADSENSE_CLIENT_ID) . ", DIRECT, f08c47fec0942fa0\n");
echo count($pages), " pages ($n sales, " . count($stores) . " shops)\n";
