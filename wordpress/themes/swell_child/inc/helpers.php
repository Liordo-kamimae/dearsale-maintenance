<?php

if (!defined('ABSPATH')) {
    exit;
}

function sale_category_labels(): array
{
    return [
        'general_ec' => '総合EC',
        'fashion' => 'ファッション',
        'cosmetics' => 'コスメ',
        'interior' => 'インテリア・家具',
        'goods' => '雑貨・日用品',
        'drugstore' => 'ドラッグストア',
        'electronics' => '家電・ガジェット',
        'sports' => 'スポーツ・アウトドア',
    ];
}

/**
 * タグ: URL は英数字スラッグ、DB/表示は日本語ラベル。
 *
 * @return array<string, string> slug => label
 */
function sale_tag_map(): array
{
    return [
        'ladies' => 'レディース',
        'mens' => 'メンズ',
        'petit-price' => 'プチプラ',
        'high-brand' => 'ハイブランド',
        'korea' => '韓国',
        'overseas' => '海外',
        'cosmetics' => 'コスメ',
        'furniture' => '家具',
        'electronics' => '家電',
        'daily' => '日用品',
        'shoes' => '靴',
        'kids' => 'キッズ',
        'sports' => 'スポーツ',
    ];
}

/**
 * @return string[]
 */
function sale_tag_labels(): array
{
    return array_values(sale_tag_map());
}

function sale_tag_label_for_slug(string $slug): string
{
    $map = sale_tag_map();
    return $map[$slug] ?? '';
}

function sale_tag_slug_for_label(string $label): string
{
    $flip = array_flip(sale_tag_map());
    return $flip[$label] ?? '';
}

/**
 * URL クエリは WP 予約語を避ける（tag / category は 404 の原因になる）。
 */
function sale_request_category(): string
{
    $raw = '';
    if (isset($_GET['sale_cat'])) {
        $raw = sanitize_key(wp_unslash($_GET['sale_cat']));
    } elseif (isset($_GET['category'])) {
        // 旧リンク互換
        $raw = sanitize_key(wp_unslash($_GET['category']));
    }
    if ($raw === '' || $raw === 'all') {
        return 'all';
    }
    $labels = sale_category_labels();
    return isset($labels[$raw]) ? $raw : 'all';
}

/**
 * 選択中タグの日本語ラベル一覧（AND 検索用）。URL は ?sale_tag=ladies,korea
 *
 * @return string[]
 */
function sale_request_tags(): array
{
    $parts = [];
    if (isset($_GET['sale_tag'])) {
        $raw = wp_unslash($_GET['sale_tag']);
        if (is_array($raw)) {
            foreach ($raw as $item) {
                if (is_string($item) && $item !== '') {
                    $parts[] = sanitize_text_field($item);
                }
            }
        } else {
            $text = sanitize_text_field((string) $raw);
            if ($text !== '') {
                $parts = preg_split('/[,\s]+/', $text) ?: [];
            }
        }
    } elseif (isset($_GET['tag'])) {
        // 旧リンク互換（単一）
        $legacy = sanitize_text_field(wp_unslash($_GET['tag']));
        if ($legacy !== '') {
            $parts = [$legacy];
        }
    }

    $selected = [];
    $map = sale_tag_map();
    foreach ($parts as $part) {
        $part = trim((string) $part);
        if ($part === '') {
            continue;
        }
        $slug = sanitize_key($part);
        if (isset($map[$slug])) {
            $selected[$map[$slug]] = true;
            continue;
        }
        if (in_array($part, sale_tag_labels(), true)) {
            $selected[$part] = true;
        }
    }

    // 表示順はマップ順に揃える
    $ordered = [];
    foreach ($map as $label) {
        if (!empty($selected[$label])) {
            $ordered[] = $label;
        }
    }
    return $ordered;
}

/**
 * @param string|string[] $tags 日本語ラベル、またはその配列
 * @return string[]
 */
function sale_normalize_tag_labels($tags): array
{
    if (is_string($tags)) {
        $tags = $tags === '' ? [] : [$tags];
    }
    if (!is_array($tags)) {
        return [];
    }
    $allowed = sale_tag_labels();
    $out = [];
    foreach ($tags as $tag) {
        if (is_string($tag) && in_array($tag, $allowed, true)) {
            $out[$tag] = true;
        }
    }
    $ordered = [];
    foreach ($allowed as $label) {
        if (!empty($out[$label])) {
            $ordered[] = $label;
        }
    }
    return $ordered;
}

/**
 * 絞り込み用のクエリ引数を組み立てる。
 * $tags は日本語ラベル（単一 or 配列）。
 *
 * @param string|string[] $tags
 * @return array<string, string>
 */
function sale_filter_query_args(string $category = 'all', $tags = [], string $ym = ''): array
{
    $args = [];
    if ($category !== '' && $category !== 'all') {
        $args['sale_cat'] = $category;
    }
    $labels = sale_normalize_tag_labels($tags);
    if ($labels) {
        $slugs = [];
        foreach ($labels as $label) {
            $slug = sale_tag_slug_for_label($label);
            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }
        if ($slugs) {
            $args['sale_tag'] = implode(',', $slugs);
        }
    }
    if ($ym !== '') {
        $args['ym'] = $ym;
    }
    return $args;
}

/**
 * タグチップ用: クリックで追加/解除した次の選択状態。
 *
 * @param string[] $current_labels
 * @return string[]
 */
function sale_toggle_tag_labels(array $current_labels, string $label): array
{
    $current = sale_normalize_tag_labels($current_labels);
    if (in_array($label, $current, true)) {
        return array_values(array_filter($current, static function ($item) use ($label): bool {
            return $item !== $label;
        }));
    }
    $current[] = $label;
    return sale_normalize_tag_labels($current);
}

/**
 * @param array<string, mixed> $store
 * @return string[]
 */
function sale_store_tags(array $store): array
{
    $tags = $store['tags'] ?? [];
    if (!is_array($tags)) {
        return [];
    }
    $allowed = sale_tag_labels();
    $out = [];
    foreach ($tags as $tag) {
        if (is_string($tag) && in_array($tag, $allowed, true)) {
            $out[] = $tag;
        }
    }
    return $out;
}

/**
 * 店舗が指定タグをすべて持つか（AND）。
 *
 * @param string|string[] $tags
 */
function sale_store_has_all_tags(array $store, $tags): bool
{
    $need = sale_normalize_tag_labels($tags);
    if (!$need) {
        return true;
    }
    $have = sale_store_tags($store);
    foreach ($need as $tag) {
        if (!in_array($tag, $have, true)) {
            return false;
        }
    }
    return true;
}

/**
 * @param array<int, array<string, mixed>> $stores
 * @param string|string[] $tags
 * @return array<int, array<string, mixed>>
 */
function sale_filter_stores_by_tag(array $stores, $tags): array
{
    $need = sale_normalize_tag_labels($tags);
    if (!$need) {
        return $stores;
    }
    return array_values(array_filter($stores, static function ($store) use ($need): bool {
        return sale_store_has_all_tags($store, $need);
    }));
}

/**
 * 店舗のあいうえお用よみ（ひらがな）。スラッグ→よみ。未登録は name。
 */
function sale_store_reading(array $store): string
{
    static $readings = [
        '3coins' => 'すりーこいんず',
        'abc-mart' => 'えーびーしーまーと',
        'actus' => 'あくとぅす',
        'amazon-jp' => 'あまぞん',
        'beams' => 'びーむす',
        'biccamera' => 'びっくかめら',
        'cainz' => 'かいんず',
        'cosme' => 'あっとこすめ',
        'donki' => 'どんきほーて',
        'earth-music-ecology' => 'あーすみゅーじっくあんどえころじー',
        'farfetch' => 'ふぁーふぇっち',
        'francfranc' => 'ふらんふらん',
        'global-work' => 'ぐろーばるわーく',
        'gu' => 'じーゆー',
        'hm' => 'えいちあんどえむ',
        'honeys' => 'はにーず',
        'ikea-jp' => 'いけあ',
        'ingni' => 'いんぐ',
        'loft' => 'ろふと',
        'lowrys-farm' => 'らうりーずふぁーむ',
        'lowya' => 'らうや',
        'marui' => 'まるい',
        'matsukiyo' => 'まつきよここから',
        'muji' => 'むじるしりょうひん',
        'musinsa' => 'むしんさ',
        'nitori' => 'にとり',
        'nugu' => 'ぬぐ',
        'olive-young' => 'おりーぶやんぐ',
        'pal-closet' => 'ぱるくろぜっと',
        'qoo10' => 'きゅーてん',
        'rakuten' => 'らくてんいちば',
        'rakuten-fashion' => 'らくてんふぁっしょん',
        'shein' => 'しいん',
        'shiseido' => 'しせいどう',
        'ssense' => 'えすせんす',
        'temu' => 'てむ',
        'uniqlo' => 'ゆにくろ',
        'urban-research' => 'あーばんりさーち',
        'vt-cosmetics' => 'ぶいてぃー',
        'wego' => 'うぃーごー',
        'welcia' => 'うえるしあ',
        'world-online' => 'わーるどおんらいんすとあ',
        'yahoo-shopping' => 'やふうしょっぴんぐ',
        'yamada' => 'やまだうぇぶこむ',
        'yodobashi' => 'よどばし',
        'zara' => 'ざら',
        'zozotown' => 'ぞぞたうん',
    ];

    $slug = (string) ($store['slug'] ?? '');
    if ($slug !== '' && isset($readings[$slug])) {
        return $readings[$slug];
    }

    $name = (string) ($store['name'] ?? '');
    if ($name === '') {
        return $slug;
    }

    // カタカナ→ひらがな（未登録の日本語名向け）
    $kana = mb_convert_kana($name, 'c', 'UTF-8');
    return $kana !== '' ? $kana : $name;
}

/**
 * 店舗をあいうえお順で並べる（よみ／表示名）。
 *
 * @param array<int, array<string, mixed>> $stores
 * @return array<int, array<string, mixed>>
 */
function sale_sort_stores_by_name(array $stores): array
{
    usort($stores, static function ($a, $b) {
        $ka = sale_store_reading($a);
        $kb = sale_store_reading($b);
        $cmp = strcmp($ka, $kb);
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
    });
    return $stores;
}

/**
 * セール一覧を、店舗タグで絞り込む（AND）。
 *
 * @param array<int, array<string, mixed>> $campaigns
 * @param array<int, array<string, mixed>> $stores
 * @param string|string[] $tags
 * @return array<int, array<string, mixed>>
 */
function sale_filter_campaigns_by_tag(array $campaigns, $tags, array $stores): array
{
    $need = sale_normalize_tag_labels($tags);
    if (!$need) {
        return $campaigns;
    }
    $slugs = [];
    foreach ($stores as $store) {
        if (empty($store['slug'])) {
            continue;
        }
        if (sale_store_has_all_tags($store, $need)) {
            $slugs[(string) $store['slug']] = true;
        }
    }
    return array_values(array_filter($campaigns, static function ($campaign) use ($slugs): bool {
        $slug = (string) ($campaign['store_slug'] ?? '');
        return $slug !== '' && !empty($slugs[$slug]);
    }));
}

/**
 * /shops/ のショップ名検索（?shop_q=）。$_GET のみで読む。
 */
function sale_request_shop_query(): string
{
    $raw = isset($_GET['shop_q']) ? wp_unslash((string) $_GET['shop_q']) : '';
    return trim(sanitize_text_field($raw));
}

/**
 * ショップ名（表記・読み）の部分一致で絞る。大文字小文字・全角半角スペースは区別しない。
 *
 * @param array<int, array<string, mixed>> $stores
 * @return array<int, array<string, mixed>>
 */
function sale_filter_stores_by_name(array $stores, string $query): array
{
    $norm = static fn (string $v): string => mb_strtolower(preg_replace('/[\s　]+/u', '', mb_convert_kana($v, 'KVasc')) ?? $v);
    $q = $norm($query);
    if ($q === '') {
        return $stores;
    }
    return array_values(array_filter($stores, static function ($store) use ($norm, $q): bool {
        $hay = $norm((string) ($store['name'] ?? '')) . ' ' . $norm(sale_store_reading($store));
        return mb_strpos($hay, $q) !== false;
    }));
}

/**
 * SALE LIST 用：左カラムの絞り込み（カテゴリ＝ラジオ、タグ＝チェックボックス）。
 *
 * @param string|string[] $tags
 */
function sale_render_sale_list_filters(string $base_url, string $category, $tags = [], bool $with_search = false, bool $with_shop_q = false): void
{
    $category = ($category === '' ? 'all' : $category);
    $selected = sale_normalize_tag_labels($tags);
    $selected_slugs = [];
    foreach ($selected as $label) {
        $slug = sale_tag_slug_for_label($label);
        if ($slug !== '') {
            $selected_slugs[] = $slug;
        }
    }
  // スマホ：「ショップ名」「セール名」以下の条件は、初期で折りたたむ（PC では常に表示）
  $sp = $with_search ? sale_request_search_params() : [];
  $active_n = count($selected_slugs);
  if ($with_shop_q && sale_request_shop_query() !== '') {
      $active_n++;
  }
  if ($with_search) {
      foreach (['title', 'from', 'to'] as $k) {
          if (!empty($sp[$k])) {
              $active_n++;
          }
      }
  }
    ?>
<form class="sale-cal__list-filters<?php echo $active_n > 0 ? ' has-active' : ''; ?>" method="get" action="<?php echo esc_url($base_url); ?>" data-auto-submit>
  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">カテゴリ</legend>
    <select class="sale-cal__search-input sale-cal__list-filter-select" name="sale_cat" aria-label="カテゴリ">
      <option value="all"<?php selected($category, 'all'); ?>>すべて</option>
      <?php foreach (sale_category_labels() as $key => $label) : ?>
        <option value="<?php echo esc_attr($key); ?>"<?php selected($category, $key); ?>><?php echo esc_html($label); ?></option>
      <?php endforeach; ?>
    </select>
  </fieldset>

  <?php
  $open_fold = static function (): void {
      ?>
  <div class="sale-cal__filter-fold" id="sale-filter-fold">
      <?php
  };
  ?>
  <?php if ($with_shop_q) : ?>
  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">ショップ名</legend>
    <input class="sale-cal__search-input" type="search" name="shop_q" value="<?php echo esc_attr(sale_request_shop_query()); ?>" placeholder="例: IKEA" autocomplete="off" aria-label="ショップ名" />
  </fieldset>
  <?php endif; ?>

  <?php if ($with_search) : ?>
  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">ショップ名</legend>
    <?php
    $shop_options = sale_fetch_stores($category === 'all' ? null : $category);
    $shop_options = is_array($shop_options) ? sale_sort_stores_by_name($shop_options) : [];
    ?>
    <select class="sale-cal__search-input sale-cal__list-filter-select" name="store" aria-label="ショップ名">
      <option value="">指定なし</option>
      <?php foreach ($shop_options as $shop) :
          $shop_slug = (string) ($shop['slug'] ?? '');
          if ($shop_slug === '') {
              continue;
          }
          ?>
        <option value="<?php echo esc_attr($shop_slug); ?>"<?php selected($sp['store'], $shop_slug); ?>><?php echo esc_html((string) ($shop['name'] ?? $shop_slug)); ?></option>
      <?php endforeach; ?>
    </select>
  </fieldset>

  <?php $open_fold(); ?>
  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">セール名</legend>
    <input class="sale-cal__search-input" type="search" name="title" value="<?php echo esc_attr($sp['title']); ?>" placeholder="例: ブラックフライデー" autocomplete="off" />
  </fieldset>
  <?php endif; ?>

  <?php if ($with_shop_q) { $open_fold(); } ?>
  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">タグ<span class="sale-cal__list-filter-note">（複数選択可）</span></legend>
    <div class="sale-cal__list-filter-tags">
    <?php foreach (sale_tag_map() as $slug => $label) : ?>
      <label class="sale-cal__list-filter-tag">
        <input type="checkbox" name="sale_tag[]" value="<?php echo esc_attr($slug); ?>"<?php checked(in_array($slug, $selected_slugs, true)); ?> />
        <span><?php echo esc_html($label); ?></span>
      </label>
    <?php endforeach; ?>
    </div>
  </fieldset>

  <?php if ($with_search) : ?>
  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">期間</legend>
    <input class="sale-cal__search-input" type="date" name="from" value="<?php echo esc_attr($sp['from']); ?>" aria-label="開始日" />
    <input class="sale-cal__search-input" type="date" name="to" value="<?php echo esc_attr($sp['to']); ?>" aria-label="終了日" />
  </fieldset>

  <fieldset class="sale-cal__list-filter-group">
    <legend class="sale-cal__list-filter-legend">状態<span class="sale-cal__list-filter-note">（複数選択可）</span></legend>
    <input type="hidden" name="sf" value="1" />
    <div class="sale-cal__list-filter-options">
    <?php foreach (['active' => '開催中', 'upcoming' => '開催予定', 'ended' => '終了'] as $st_key => $st_label) : ?>
      <label class="sale-cal__list-filter-option">
        <input type="checkbox" name="state[]" value="<?php echo esc_attr($st_key); ?>"<?php checked(in_array($st_key, $sp['state'], true)); ?> />
        <span><?php echo esc_html($st_label); ?></span>
      </label>
    <?php endforeach; ?>
    </div>
  </fieldset>
  <?php endif; ?>

  </div><!-- /.sale-cal__filter-fold -->

  <div class="sale-cal__list-filter-actions">
    <a class="sale-cal__text-link" href="<?php echo esc_url($base_url); ?>">条件をクリア</a>
    <?php if ($active_n > 0) : ?><span class="sale-cal__list-filter-count">（<?php echo (int) $active_n; ?>件選択中）</span><?php endif; ?>
  </div>
</form>
<button type="button" class="sale-cal__filter-toggle" aria-expanded="false" aria-controls="sale-filter-fold">
  <span class="sale-cal__filter-toggle-label" data-closed="＋ さらに絞り込む" data-open="－ 絞り込みを閉じる">＋ さらに絞り込む</span>
</button>
<script>
(function () {
  var KEY = "sale-filter-focus";
  document.querySelectorAll(".sale-cal__list-filters[data-auto-submit]").forEach(function (form) {
    // スマホ：詳細条件の折りたたみ（初期は閉じる。絞り込みで再読み込みしても開いたままにする）
    var toggle = form.parentNode.querySelector(".sale-cal__filter-toggle");
    var fold = form.querySelector(".sale-cal__filter-fold");
    if (toggle && fold) {
      var OPEN_KEY = "sale-filter-open:" + location.pathname;
      function setOpen(open) {
        fold.classList.toggle("is-open", open);
        toggle.classList.toggle("is-open", open);
        form.classList.toggle("is-fold-open", open);
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        var label = toggle.querySelector(".sale-cal__filter-toggle-label");
        if (label) { label.textContent = label.getAttribute(open ? "data-open" : "data-closed"); }
        try { sessionStorage.setItem(OPEN_KEY, open ? "1" : "0"); } catch (err) {}
      }
      try { if (sessionStorage.getItem(OPEN_KEY) === "1") { setOpen(true); } } catch (err) {}
      toggle.addEventListener("click", function () { setOpen(!fold.classList.contains("is-open")); });
    }
    var timer = null;
    var composing = false;
    function submit() {
      if (typeof form.requestSubmit === "function") {
        form.requestSubmit();
      } else {
        form.submit();
      }
    }
    // 選択式（カテゴリ・タグ・状態・期間）は即反映
    form.addEventListener("change", function (e) {
      if (e.target && e.target.type === "search") { return; }
      submit();
    });
    // テキスト（ショップ名・セール名）は入力が止まったら反映。IME 変換中は待つ
    form.querySelectorAll('input[type="search"]').forEach(function (input) {
      input.addEventListener("compositionstart", function () { composing = true; });
      input.addEventListener("compositionend", function () { composing = false; });
      input.addEventListener("input", function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
          if (composing) { return; }
          try { sessionStorage.setItem(KEY, input.name); } catch (err) {}
          submit();
        }, 800);
      });
      input.addEventListener("keydown", function () { clearTimeout(timer); });
    });
    // 再読み込み後、入力していた欄にカーソルを戻す
    try {
      var name = sessionStorage.getItem(KEY);
      if (name) {
        sessionStorage.removeItem(KEY);
        var el = form.querySelector('input[name="' + name + '"]');
        if (el) {
          el.focus();
          var len = el.value.length;
          el.setSelectionRange(len, len);
        }
      }
    } catch (err) {}
  });
})();
</script>
    <?php
}

/**
 * トップなどのカテゴリ＋タグ絞り込み（タグは複数 AND・トグル選択）。
 *
 * @param string|string[] $tags
 */
function sale_render_filter_chips(string $base_url, string $category, $tags = [], string $ym = ''): void
{
    $labels = sale_category_labels();
    $cats = array_merge(['all' => 'すべて'], $labels);
    $category = ($category === '' ? 'all' : $category);
    $selected = sale_normalize_tag_labels($tags);
    ?>
<nav class="sale-cal__chips" aria-label="カテゴリ">
    <?php foreach ($cats as $key => $label) :
        $args = sale_filter_query_args($key, $selected, $ym);
        $url = $args ? add_query_arg($args, $base_url) : $base_url;
        $active = $category === $key ? ' is-active' : '';
        ?>
  <a class="sale-cal__chip<?php echo esc_attr($active); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</nav>
<nav class="sale-cal__chips sale-cal__chips--tags" aria-label="タグ（複数選択・すべて含む）">
    <?php
    $all_args = sale_filter_query_args($category, [], $ym);
    $all_url = $all_args ? add_query_arg($all_args, $base_url) : $base_url;
    ?>
  <a class="sale-cal__chip<?php echo !$selected ? ' is-active' : ''; ?>" href="<?php echo esc_url($all_url); ?>">タグすべて</a>
    <?php foreach (sale_tag_map() as $slug => $label) :
        $next = sale_toggle_tag_labels($selected, $label);
        $args = sale_filter_query_args($category, $next, $ym);
        $url = $args ? add_query_arg($args, $base_url) : $base_url;
        $active = in_array($label, $selected, true) ? ' is-active' : '';
        ?>
  <a class="sale-cal__chip<?php echo esc_attr($active); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</nav>
    <?php
}

function sale_category_label(?string $key): string
{
    $labels = sale_category_labels();
    return $labels[$key] ?? ($key ?: '');
}

function sale_campaign_end_is_estimated(array $campaign): bool
{
    $value = $campaign['ends_at_estimated'] ?? false;
    return $value === true || $value === 1 || $value === '1' || $value === 'true';
}

/**
 * 終了が推定のときは「終了日未定」と、仮の日時を目安として出す。
 */
function sale_time_is_known(array $campaign, string $key): bool
{
    if (!array_key_exists($key, $campaign)) {
        return true;
    }
    $value = $campaign[$key];
    return $value === true || $value === 1 || $value === '1' || $value === 'true';
}

function sale_format_point_jst(string $iso, bool $with_time): string
{
    try {
        $dt = new DateTimeImmutable($iso);
        $dt = $dt->setTimezone(new DateTimeZone('Asia/Tokyo'));
        $weekdays = ['日', '月', '火', '水', '木', '金', '土'];
        $w = $weekdays[(int) $dt->format('w')] ?? '';
        $text = $dt->format('n/j') . " ({$w})";
        if ($with_time) {
            $text .= ' ' . $dt->format('H:i');
        }
        return $text;
    } catch (Exception $e) {
        return $iso;
    }
}

function sale_format_campaign_range(array $campaign): string
{
    $start = sale_format_point_jst(
        (string) ($campaign['starts_at'] ?? ''),
        sale_time_is_known($campaign, 'starts_time_known'),
    );
    $end = sale_format_point_jst(
        (string) ($campaign['ends_at'] ?? ''),
        sale_time_is_known($campaign, 'ends_time_known'),
    );
    if (!sale_campaign_end_is_estimated($campaign)) {
        return $start . ' 〜 ' . $end;
    }
    return $start . ' 〜 終了日未定（目安 ' . $end . '）';
}

/**
 * 主CTA用URL: アフィ → 公式（代替は別リスト）。
 */
function sale_outbound_url(array $store): string
{
    if (!empty($store['affiliate_url'])) {
        return (string) $store['affiliate_url'];
    }
    return (string) ($store['official_url'] ?? '#');
}

/**
 * セールのリンク先。セールのアフィリエイトURL → 詳細URL → 公式URL。お知らせURLは使わない。
 * セールのアフィリエイトURLは、管理者が入れたものをそのまま使う（加工しない）。
 * 詳細URL・公式URLには、アフィリエイトのパラメータを足さない（加工しない）。
 */
function sale_campaign_outbound_url(array $campaign, ?array $store): string
{
    $campaign_affiliate = sale_http_url((string) ($campaign['affiliate_url'] ?? ''));
    if ($campaign_affiliate !== '') {
        return $campaign_affiliate;
    }
    $detail = sale_http_url((string) ($campaign['detail_url'] ?? ''));
    $official = is_array($store) ? sale_http_url((string) ($store['official_url'] ?? '')) : '';
    return $detail !== '' ? $detail : $official;
}

function sale_http_url(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    $parts = wp_parse_url($value);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return '';
    }
    $scheme = strtolower((string) $parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }
    return $value;
}

/**
 * このリンクがアフィリエイトリンクか。
 * セールのアフィリエイトURL（管理画面で入力）、または店舗のアフィリエイトURLそのものだけ true。
 */
function sale_is_affiliate_link(string $href, ?array $store, ?array $campaign = null): bool
{
    if ($href === '') {
        return false;
    }
    if (is_array($campaign) && $href === sale_http_url((string) ($campaign['affiliate_url'] ?? ''))) {
        return true;
    }
    return is_array($store) && $href === sale_http_url((string) ($store['affiliate_url'] ?? ''));
}

/**
 * 外部リンク用の属性（rel / target）。アフィリエイトリンクだけ nofollow sponsored を付ける。
 */
function sale_outbound_attrs(string $href, ?array $store, ?array $campaign = null): string
{
    $rel = sale_is_affiliate_link($href, $store, $campaign) ? 'nofollow sponsored noopener' : 'noopener';
    return ' rel="' . $rel . '" target="_blank"';
}

function sale_campaign_url(array $campaign): string
{
    $slug = (string) ($campaign['public_slug'] ?? '');
    if ($slug !== '') {
        return home_url('/sales/' . rawurlencode($slug) . '/');
    }
    $store = (string) ($campaign['store_slug'] ?? '');
    if ($store !== '') {
        return home_url('/shops/' . rawurlencode($store) . '/');
    }
    return home_url('/');
}

function sale_store_initial(array $store): string
{
    $name = trim((string) ($store['name'] ?? ''));
    if ($name === '') {
        return '?';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($name, 0, 1);
    }
    return substr($name, 0, 1);
}

/**
 * 概要欄で許可するインライン HTML。
 *
 * @return array<string, array<string, bool>>
 */
function sale_summary_allowed_html(): array
{
    return [
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'br' => [],
    ];
}

/**
 * 概要を安全な HTML として出力（改行・太字など）。
 */
function sale_format_summary(string $summary): string
{
    $summary = trim($summary);
    if ($summary === '') {
        return '';
    }
    $clean = wp_kses($summary, sale_summary_allowed_html());
    return nl2br($clean, false);
}

/**
 * 公開面に出したくないテスト／下書き表記を除外。
 */
function sale_is_public_campaign(array $campaign): bool
{
    $title = (string) ($campaign['title'] ?? '');
    $summary = wp_strip_all_tags((string) ($campaign['summary'] ?? ''));
    $blob = $title . ' ' . $summary;
    if (preg_match('/テスト|下書き|確認用|sandbox|dummy/iu', $blob)) {
        return false;
    }
    return true;
}

/**
 * @param array<int, array<string, mixed>> $campaigns
 * @return array<int, array<string, mixed>>
 */
function sale_filter_public_campaigns(array $campaigns): array
{
    return array_values(array_filter($campaigns, 'sale_is_public_campaign'));
}

/**
 * トップ／404／SALE LIST／SHOPS／PRIVACY／TERMS 以外は右サイドバー付き2カラム（ABOUT・INFO は2カラム）。
 * 店舗・セール詳細（sale_view）は常に2カラム。
 */
function sale_should_show_sidebar(): bool
{
    if ((string) get_query_var('sale_view') !== '') {
        return (bool) apply_filters('sale_show_sidebar', true);
    }
    if (is_front_page() || is_home() || is_404() || is_page(['sale-list', 'shops', 'privacy', 'terms'])) {
        return false;
    }
    return (bool) apply_filters('sale_show_sidebar', true);
}

/**
 * トップと同じフルブリード枠（本物の404含む）。
 * 店舗・セール詳細は下層の2カラム枠を使う。
 */
function sale_is_home_frame(): bool
{
    if ((string) get_query_var('sale_view') !== '') {
        return false;
    }
    return is_front_page() || is_home() || is_404();
}

add_filter('body_class', static function (array $classes): array {
    $classes[] = sale_should_show_sidebar() ? 'sale-has-sidebar' : 'sale-no-sidebar';
    return $classes;
}, 30);

/** SWELL がサイドバー判定を持つ場合、トップ以外で表示させる */
add_filter('swell_is_show_sidebar', static function ($show) {
    return sale_should_show_sidebar() ? true : false;
});

/**
 * SWELL のヘッダー／フッター内にコンテンツを載せる。
 */
function sale_render_with_swell(callable $content): void
{
    get_header();

    // 赤帯: トップ／404はフッター上のみ／下層はヘッダー下＋フッター上（いずれも全幅）
    $home_frame = sale_is_home_frame();
    if (!$home_frame && function_exists('sale_render_active_ticker')) {
        sale_render_active_ticker();
    }

    $show_sidebar = sale_should_show_sidebar();
    if ($show_sidebar) {
        // .l-content は SWELL の flex 指定が当たりグリッドが崩れるので付けない
        // .l-container でヘッダーと同じ左右幅・余白に揃える
        $frame_class = 'l-container sale-cal-frame sale-cal-frame--2col';
    } elseif ($home_frame) {
        $frame_class = 'l-content sale-cal-frame sale-cal-frame--home';
    } else {
        $frame_class = 'l-container l-content sale-cal-frame sale-cal-frame--1col';
    }

    echo '<div class="' . esc_attr($frame_class) . '">';
    echo '<main id="main_content" class="l-mainContent l-article">';
    echo '<div class="l-mainContent__inner">';
    echo '<div class="sale-cal">';
    if (function_exists('sale_render_site_nav')) {
        sale_render_site_nav();
    }
    $content();
    echo '</div>';
    echo '</div>';
    echo '</main>';
    if ($show_sidebar) {
        // 子テーマ sidebar.php（sale_render_sidebar）
        get_sidebar();
    }
    echo '</div>';

    // フッター上の帯・Dear Sale フッターは footer.php に一本化（SWELLフッター二重防止）
    get_footer();
}
