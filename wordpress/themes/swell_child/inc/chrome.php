<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * サイト名（表記は末尾のピリオドまで含めて「DEAR SALE.」）。ロゴ画像は sale_brand_logo_url()。
 * alt・title・OGP・構造化データ・本文など、サイト名を出す所はすべてこの関数を使う。
 */
function sale_brand_name(): string
{
    return (string) apply_filters('sale_brand_name', 'DEAR SALE.');
}

/** ロゴ（assets/logo.svg。リポジトリ design/LOGO/output/logo.svg と同ファイル）。 */
function sale_brand_logo_url(): string
{
    $path = get_stylesheet_directory() . '/assets/logo.svg';
    $url = get_stylesheet_directory_uri() . '/assets/logo.svg';
    if (file_exists($path)) {
        $url .= '?v=' . (string) filemtime($path);
    }
    return (string) apply_filters('sale_brand_logo_url', $url);
}

/**
 * @return array<int, array{label: string, url: string, match: callable|null}>
 */
function sale_nav_items(): array
{
    return [
        [
            'label' => 'SALE LIST',
            'url' => home_url('/sale-list/'),
            'match' => static function (): bool {
                return is_page('sale-list') || get_query_var('sale_view') === 'sale';
            },
        ],
        [
            'label' => 'SHOPS',
            'url' => home_url('/shops/'),
            'match' => static function (): bool {
                return is_page('shops') || get_query_var('sale_view') === 'store';
            },
        ],
        [
            'label' => 'ABOUT',
            'url' => home_url('/about/'),
            'match' => static function (): bool {
                return is_page('about');
            },
        ],
    ];
}

/**
 * SWELL のグローバルナビ（header_menu）はメニュー未設定時に
 * 公開中の固定ページを新しい順に5件出してしまう（子ページも混ざる）。
 * 未設定時の表示を、サイトの正式なナビ項目（sale_nav_items）に差し替える。
 */
/**
 * スマホのハンバーガーメニューに足す項目（ヘッダーの3項目に加えて表示）。
 *
 * @return array<int, array{label: string, url: string, sub: bool}>
 */
function sale_spmenu_extra_items(): array
{
    return [
        ['label' => 'INFO', 'url' => home_url('/info/'), 'sub' => false],
        ['label' => 'CONTACT', 'url' => home_url('/contact/'), 'sub' => false],
        ['label' => 'PRIVACY POLICY', 'url' => home_url('/privacy/'), 'sub' => true],
        ['label' => 'TERMS OF SERVICE', 'url' => home_url('/terms/'), 'sub' => true],
    ];
}

function sale_swell_header_fallback(bool $with_extra = false): void
{
    foreach (sale_nav_items() as $item) {
        $current = is_callable($item['match'] ?? null) && ($item['match'])() ? ' current-menu-item' : '';
        echo '<li class="menu-item' . esc_attr($current) . '"><a class="sale-cal__link-plain" href="' . esc_url($item['url']) . '"><span class="ttl">'
            . esc_html($item['label']) . '</span></a></li>';
    }
    if ($with_extra) {
        foreach (sale_spmenu_extra_items() as $i => $item) {
            // フッターにあるページ（INFO / CONTACT / PRIVACY / TERMS）は、まとめてメニュー下部に置く
            $class = 'menu-item sale-spnav-sub' . ($i === 0 ? ' sale-spnav-bottom' : '');
            echo '<li class="' . esc_attr($class) . '"><a class="sale-cal__link-plain" href="' . esc_url($item['url']) . '"><span class="ttl">'
                . esc_html($item['label']) . '</span></a></li>';
        }
    }
}

add_filter('wp_nav_menu_args', static function (array $args): array {
    if (($args['theme_location'] ?? '') === 'header_menu') {
        $args['fallback_cb'] = 'sale_swell_header_fallback';
    }
    return $args;
});

/**
 * ヘッダーメニューが管理画面で設定されていても、正式ナビ4項目に固定する。
 *
 * @param string|null $output
 * @param stdClass    $args
 * @return string|null
 */
add_filter('pre_wp_nav_menu', static function ($output, $args) {
    if (($args->theme_location ?? '') !== 'header_menu') {
        return $output;
    }

    $menu_class = (string) ($args->menu_class ?? 'menu');
    $container = $args->container ?? 'div';
    $container_class = (string) ($args->container_class ?? '');
    $container_id = (string) ($args->container_id ?? '');
    $items_wrap = (string) ($args->items_wrap ?? '<ul id="%1$s" class="%2$s">%3$s</ul>');

    ob_start();
    sale_swell_header_fallback(strpos($items_wrap, 'c-spnav') !== false || strpos($menu_class, 'c-spnav') !== false);
    $items_html = (string) ob_get_clean();

    $menu_id = (string) ($args->menu_id ?? 'menu-header');
    $list = sprintf($items_wrap, esc_attr($menu_id), esc_attr($menu_class), $items_html);

    if (!$container) {
        return $list;
    }

    $tag = tag_escape((string) $container);
    $attrs = '';
    if ($container_id !== '') {
        $attrs .= ' id="' . esc_attr($container_id) . '"';
    }
    if ($container_class !== '') {
        $attrs .= ' class="' . esc_attr($container_class) . '"';
    }
    return '<' . $tag . $attrs . '>' . $list . '</' . $tag . '>';
}, 10, 2);
/**
 * SWELL ヘッダーの「SALES」文字ロゴを Dear Sale 画像に差し替える。
 * 子テーマ側で別ヘッダーを出さない（二重防止）。
 */
add_filter('swell_parts_head_logo', static function ($html, $is_fixbar = false) {
    $url = sale_brand_logo_url();
    $name = sale_brand_name();
    $tag = (function_exists('is_front_page') && is_front_page() && !$is_fixbar) ? 'h1' : 'div';
    $img = sprintf(
        '<img src="%s" alt="%s" class="c-headLogo__img sale-cal__brand-logo" width="195" height="35" decoding="async">',
        esc_url($url),
        esc_attr($name),
    );
    return sprintf(
        '<%1$s class="c-headLogo -img"><a href="%2$s" title="%3$s" class="c-headLogo__link" rel="home">%4$s</a></%1$s>',
        $tag,
        esc_url(home_url('/')),
        esc_attr($name),
        $img,
    );
}, 10, 2);

/** @deprecated 二重ヘッダー防止のため、SWELL ヘッダーのみ使う。呼び出しは no-op。 */
function sale_render_site_nav(): void
{
}

function sale_render_site_footer(): void
{
    $brand = sale_brand_name();
    $logo = sale_brand_logo_url();
    // コピーライトの開始年（サイト公開年）。今年が開始年より後なら「2026-2027」の形で出す
    $start_year = 2026;
    $this_year = (int) wp_date('Y');
    $year = $this_year > $start_year ? $start_year . '-' . $this_year : (string) $start_year;
    ?>
  <footer class="sale-cal__site-footer">
    <div class="sale-cal__site-footer-inner">
      <div class="sale-cal__site-footer-brand">
        <a class="sale-cal__site-footer-logo" href="<?php echo esc_url(home_url('/')); ?>">
          <img src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr($brand); ?>" width="178" height="32" decoding="async" />
        </a>
        <p class="sale-cal__site-footer-lead">
          さまざまなショップのセール＆キャンペーン情報を集めたポータルサイト。<br />開催中のセールから、これから始まるお得な情報までまとめてチェックできます。
        </p>
      </div>
      <p class="sale-cal__site-footer-copy">&copy; <?php echo esc_html($year); ?> <?php echo esc_html(strtoupper($brand)); ?></p>
    </div>
    <nav class="sale-cal__footer-nav sale-cal__links-plain" aria-label="フッター">
      <span class="sale-cal__footer-nav-row">
        <a href="<?php echo esc_url(home_url('/privacy/')); ?>">PRIVACY POLICY</a>
        <a href="<?php echo esc_url(home_url('/terms/')); ?>">TERMS OF SERVICE</a>
      </span>
      <span class="sale-cal__footer-nav-row">
        <a href="<?php echo esc_url(home_url('/about/')); ?>">ABOUT</a>
        <a href="<?php echo esc_url(home_url('/info/')); ?>">INFO</a>
        <a href="<?php echo esc_url(home_url('/contact/')); ?>">CONTACT</a>
      </span>
    </nav>
  </footer>
    <?php
}

/**
 * ティッカー日付パーツ（JST）。
 *
 * @return array{date: string, dow: string}|null
 */
function sale_ticker_date_parts(?string $iso): ?array
{
    $iso = (string) $iso;
    if ($iso === '') {
        return null;
    }
    static $dow = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    try {
        $dt = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'));
        return [
            'date' => $dt->format('m.d'),
            'dow' => $dow[(int) $dt->format('w')],
        ];
    } catch (Exception $e) {
        return null;
    }
}

/**
 * 日付 + 曜日のマークアップ。
 *
 * @param array{small_dow?: bool} $args
 */
function sale_render_ticker_date_parts(string $date, string $dow, string $prefix = '', array $args = []): void
{
    if ($date === '') {
        return;
    }
    if ($prefix !== '') {
        echo esc_html($prefix);
    }
    echo esc_html($date);
    if ($dow !== '') {
        $small = array_key_exists('small_dow', $args) ? (bool) $args['small_dow'] : true;
        $class = $small ? 'sale-cal__ticker-dow' : 'sale-cal__date-dow';
        echo ' <span class="' . esc_attr($class) . '">' . esc_html($dow) . '</span>';
    }
}

/**
 * キャンペーン1件をティッカー項目へ。
 *
 * @param array<string, mixed> $c
 * @return array{store: string, title: string, start: string, start_dow: string, end: string, end_dow: string, url: string}|null
 */
function sale_ticker_item_from_campaign(array $c): ?array
{
    $store = trim((string) ($c['store_name'] ?? ''));
    $title = trim((string) ($c['title'] ?? ''));
    if ($store === '' && $title === '') {
        return null;
    }
    $start = sale_ticker_date_parts((string) ($c['starts_at'] ?? ''));
    $end = sale_ticker_date_parts((string) ($c['ends_at'] ?? ''));
    $url = function_exists('sale_campaign_url') ? sale_campaign_url($c) : '';
    return [
        'store' => $store,
        'title' => $title !== '' ? $title : $store,
        'start' => $start['date'] ?? '',
        'start_dow' => $start['dow'] ?? '',
        'end' => $end['date'] ?? '',
        'end_dow' => $end['dow'] ?? '',
        'url' => $url,
    ];
}

/**
 * ティッカー項目。開催中を優先し、5件未満なら開催予定で補完。0件なら空（非表示）。
 *
 * @return array<int, array{store: string, title: string, start: string, end: string}>
 */
function sale_ticker_items(): array
{
    if (!function_exists('sale_fetch_campaigns') || !function_exists('sale_split_campaigns')) {
        return [];
    }
    $raw = sale_fetch_campaigns(null);
    if (is_wp_error($raw) || !is_array($raw)) {
        return [];
    }
    $public = function_exists('sale_filter_public_campaigns')
        ? sale_filter_public_campaigns($raw)
        : $raw;
    $split = sale_split_campaigns($public);
    $active = $split['active'] ?? [];
    $upcoming = $split['upcoming'] ?? [];

    if (function_exists('sale_sort_campaigns_soonest_end')) {
        $active = sale_sort_campaigns_soonest_end($active);
    }
    if (function_exists('sale_sort_campaigns_soonest_start')) {
        $upcoming = sale_sort_campaigns_soonest_start($upcoming);
    }

    $min = 5;
    $source = $active;
    if (count($source) < $min) {
        $seen = [];
        foreach ($source as $c) {
            $seen[(string) ($c['id'] ?? '')] = true;
        }
        foreach ($upcoming as $c) {
            $id = (string) ($c['id'] ?? '');
            if ($id !== '' && isset($seen[$id])) {
                continue;
            }
            $source[] = $c;
            if ($id !== '') {
                $seen[$id] = true;
            }
            if (count($source) >= $min) {
                break;
            }
        }
    }

    $items = [];
    foreach ($source as $c) {
        $item = sale_ticker_item_from_campaign($c);
        if ($item) {
            $items[] = $item;
        }
    }
    return $items;
}

/**
 * ヘッダー下／フッター上の帯ティッカー（同一マークアップ）。
 * 各項目はセール詳細へリンク・右から左へループ。
 */
function sale_render_active_ticker(): void
{
    $items = sale_ticker_items();
    if (!$items) {
        return;
    }
    ?>
  <div class="sale-cal__ticker sale-cal__bleed" aria-label="開催中のセール">
    <div class="sale-cal__ticker-viewport">
      <div class="sale-cal__ticker-track">
        <?php for ($copy = 0; $copy < 2; $copy++) : ?>
          <ul class="sale-cal__ticker-group"<?php echo $copy === 1 ? ' aria-hidden="true"' : ''; ?>>
            <?php foreach ($items as $item) :
                $url = (string) ($item['url'] ?? '');
                $sr = trim(
                    $item['store'] . ' ' . $item['title'] . ' '
                    . trim($item['start'] . ' ' . ($item['start_dow'] ?? '')) . '〜'
                    . trim($item['end'] . ' ' . ($item['end_dow'] ?? ''))
                );
                $tag = $url !== '' ? 'a' : 'span';
                $tag_attrs = $url !== ''
                    ? ' class="sale-cal__ticker-link" href="' . esc_url($url) . '"'
                        . ($copy === 1 ? ' tabindex="-1"' : '')
                    : ' class="sale-cal__ticker-link"';
                ?>
              <li class="sale-cal__ticker-item">
                <<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $tag_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
                  <span class="sale-cal__ticker-copy">
                    <?php if ($item['store'] !== '' && $item['store'] !== $item['title']) : ?>
                      <span class="sale-cal__ticker-store"><?php echo esc_html($item['store']); ?></span>
                    <?php endif; ?>
                    <span class="sale-cal__ticker-title"><?php echo esc_html($item['title']); ?></span>
                  </span>
                  <?php if ($item['start'] !== '' || $item['end'] !== '') : ?>
                    <span class="sale-cal__ticker-dates" aria-hidden="true">
                      <?php if ($item['start'] !== '') : ?>
                        <span class="sale-cal__ticker-date-start"><?php sale_render_ticker_date_parts($item['start'], (string) ($item['start_dow'] ?? '')); ?></span>
                      <?php endif; ?>
                      <?php if ($item['end'] !== '') : ?>
                        <span class="sale-cal__ticker-date-end"><?php sale_render_ticker_date_parts($item['end'], (string) ($item['end_dow'] ?? ''), '- '); ?></span>
                      <?php endif; ?>
                    </span>
                  <?php endif; ?>
                  <span class="screen-reader-text"><?php echo esc_html($sr); ?></span>
                </<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endfor; ?>
      </div>
    </div>
  </div>
    <?php
}

/**
 * セクション見出し（OPEN NOW / UP COMING など共通）。
 */
function sale_render_section_heading(string $title, array $args = []): void
{
    $tag = (string) ($args['tag'] ?? 'h2');
    $tag = in_array($tag, ['h1', 'h2', 'h3', 'h4'], true) ? $tag : 'h2';
    $id = (string) ($args['id'] ?? '');
    $class = trim('sale-cal__heading ' . (string) ($args['class'] ?? ''));
    $id_attr = $id !== '' ? ' id="' . esc_attr($id) . '"' : '';
    echo '<' . $tag . $id_attr . ' class="' . esc_attr($class) . '">';
    echo '<span class="sale-cal__heading-deco" aria-hidden="true"></span>';
    echo '<span class="sale-cal__heading-text">' . esc_html($title) . '</span>';
    echo '<span class="sale-cal__heading-deco" aria-hidden="true"></span>';
    echo '</' . $tag . '>';
    $lead = (string) ($args['lead'] ?? '');
    if ($lead !== '') {
        echo '<p class="sale-cal__heading-lead">' . nl2br(esc_html($lead)) . '</p>';
    }
}

/**
 * @param array<int, array{label: string, url: string}> $items
 */
function sale_render_breadcrumbs(array $items): void
{
    if (!$items) {
        return;
    }

    $home_url = home_url('/');
    $list_items = [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'ホーム',
            'item' => $home_url,
        ],
    ];
    $position = 2;
    foreach ($items as $i => $item) {
        $is_last = $i === count($items) - 1;
        $entry = [
            '@type' => 'ListItem',
            'position' => $position,
            'name' => (string) ($item['label'] ?? ''),
        ];
        if (!$is_last && !empty($item['url'])) {
            $entry['item'] = (string) $item['url'];
        } elseif (!empty($item['url'])) {
            $entry['item'] = (string) $item['url'];
        } else {
            // 最終階層に URL が無いときは現在ページ URL を入れる
            $entry['item'] = (is_singular() && get_permalink() && !get_query_var('sale_view')) ? (string) get_permalink() : sale_current_request_url();
        }
        $list_items[] = $entry;
        ++$position;
    }

    $ld = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $list_items,
    ];
    echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    ?>
  <nav class="sale-cal__crumbs sale-cal__links-plain" aria-label="パンくず">
    <ol>
      <li><a href="<?php echo esc_url($home_url); ?>">ホーム</a></li>
      <?php foreach ($items as $i => $item) :
          $is_last = $i === count($items) - 1;
          ?>
        <li>
          <?php if (!$is_last && !empty($item['url'])) : ?>
            <a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['label']); ?></a>
          <?php else : ?>
            <span aria-current="page"><?php echo esc_html($item['label']); ?></span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </nav>
    <?php
}

/**
 * リクエストの絶対 URL（クエリなし）。最終パンくず用フォールバック。
 */
function sale_current_request_url(): string
{
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $path = (string) (wp_parse_url($uri, PHP_URL_PATH) ?: '/');
    return home_url($path);
}

/**
 * ISO日時候補のうち最も新しいものを返す。
 */
function sale_max_iso(string ...$candidates): ?string
{
    $best = null;
    $best_ts = null;
    foreach ($candidates as $raw) {
        $iso = trim($raw);
        if ($iso === '') {
            continue;
        }
        try {
            $dt = new DateTimeImmutable($iso);
            $ts = $dt->getTimestamp();
        } catch (Exception $e) {
            continue;
        }
        if ($best_ts === null || $ts > $best_ts) {
            $best_ts = $ts;
            $best = $dt->format('c');
        }
    }
    return $best;
}

/**
 * 運用更新日: 店舗 updated_at と各キャンペーンの updated_at / published_at の最新。
 *
 * @param array<string, mixed>|null $store
 * @param array<int, array<string, mixed>> $campaigns
 */
function sale_ops_updated_iso(?array $store = null, array $campaigns = []): ?string
{
    $list = [];
    if (is_array($store)) {
        $list[] = (string) ($store['updated_at'] ?? '');
    }
    foreach ($campaigns as $campaign) {
        if (!is_array($campaign)) {
            continue;
        }
        $list[] = (string) ($campaign['updated_at'] ?? '');
        $list[] = (string) ($campaign['published_at'] ?? '');
    }
    return $list === [] ? null : sale_max_iso(...$list);
}

/**
 * 固定ページ（About 等）用。WP の更新日があれば使う。
 */
function sale_resolve_updated_iso(?WP_Post $page = null, ?array $entity = null): ?string
{
    if (is_array($entity)) {
        $ops = sale_ops_updated_iso($entity, []);
        if ($ops) {
            return $ops;
        }
    }
    if ($page instanceof WP_Post) {
        $gmt = (string) ($page->post_modified_gmt ?? '');
        if ($gmt !== '' && $gmt !== '0000-00-00 00:00:00') {
            try {
                return (new DateTimeImmutable($gmt . ' UTC'))->format('c');
            } catch (Exception $e) {
                // fall through
            }
        }
    }
    $obj = get_queried_object();
    if ($obj instanceof WP_Post && $obj !== $page) {
        return sale_resolve_updated_iso($obj, null);
    }
    return null;
}

/**
 * H1直下のメタ行（左: 更新日 / 右: PR）。
 *
 * @param array{pr?: bool, prefix?: string, fallback_today?: bool} $args
 */
function sale_render_h1_meta(?string $iso = null, array $args = []): void
{
    $show_pr = !array_key_exists('pr', $args) || !empty($args['pr']);
    $prefix = (string) ($args['prefix'] ?? '更新日');
    $fallback_today = !empty($args['fallback_today']);

    $date_label = '';
    $datetime = '';
    if ($iso) {
        try {
            $dt = (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'));
            $date_label = $dt->format('Y.m.d');
            $datetime = $dt->format('Y-m-d');
        } catch (Exception $e) {
            $date_label = '';
        }
    }
    if ($date_label === '' && $fallback_today) {
        $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
        $date_label = $dt->format('Y.m.d');
        $datetime = $dt->format('Y-m-d');
    }
    if ($date_label === '' && !$show_pr) {
        return;
    }
    ?>
  <div class="sale-cal__h1-meta">
    <?php if ($date_label !== '') : ?>
      <time class="sale-cal__h1-updated" datetime="<?php echo esc_attr($datetime); ?>"><?php echo esc_html($prefix); ?> <?php echo esc_html($date_label); ?></time>
    <?php else : ?>
      <span class="sale-cal__h1-updated" aria-hidden="true"></span>
    <?php endif; ?>
    <?php if ($show_pr) : ?>
      <span class="sale-cal__h1-pr">PR</span>
    <?php endif; ?>
  </div>
    <?php
}

/**
 * SWELL の記事スライダーだけ止める。
 * メインビジュアル（カスタマイザー）は表示する。
 */
add_action('wp', static function (): void {
    if (!class_exists('SWELL_Theme')) {
        return;
    }
    if (method_exists('SWELL_Theme', 'set_use')) {
        SWELL_Theme::set_use('post_slider', false);
    }
}, 5);

/**
 * SWELL 標準パンくずは parts/breadcrumb.php（子）で出力停止。
 * 表示・BreadcrumbList は sale_render_breadcrumbs() のみ。
 */
