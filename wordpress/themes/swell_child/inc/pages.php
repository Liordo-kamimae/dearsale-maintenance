<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 固定ページを初回だけ自動作成し、フロントページに設定する。
 * 既存ページの本文は上書きしない（管理画面での編集を尊重）。
 * テンプレで描画するページ（home / sale-list / shops / about / privacy / contact）は本文を使わない。
 */
const SALE_PAGES_SEED_VERSION = '2';

add_action('init', 'sale_maybe_seed_wp_pages', 30);

function sale_maybe_seed_wp_pages(): void
{
    if (get_option('sale_pages_seed_version') === SALE_PAGES_SEED_VERSION) {
        return;
    }

    // フロント側の初回リクエストでも動くが、管理者セッション時のみ作成する方が安全。
    if (!is_admin() && !wp_doing_cron()) {
        // 公開側でも未シードなら一度だけ作成（ステージング反映直後のため）。
        // 多重実行を避けるためロックオプションを使う。
        if (get_transient('sale_pages_seeding')) {
            return;
        }
        set_transient('sale_pages_seeding', 1, 60);
    }

    sale_seed_wp_pages();
    update_option('sale_pages_seed_version', SALE_PAGES_SEED_VERSION);
    delete_transient('sale_pages_seeding');
    flush_rewrite_rules(false);
}

/**
 * @return array<string, int> slug => page ID
 */
function sale_seed_wp_pages(): array
{
    $brand = function_exists('sale_brand_name') ? sale_brand_name() : 'セールカレンダー';
    $created = [];

    $specs = sale_default_page_specs($brand);

    foreach ($specs as $slug => $spec) {
        $parent_id = 0;
        if (!empty($spec['parent'])) {
            $parent = get_page_by_path((string) $spec['parent']);
            if ($parent) {
                $parent_id = (int) $parent->ID;
            }
        }

        $path = $parent_id && !empty($spec['parent'])
            ? (string) $spec['parent'] . '/' . $slug
            : $slug;

        $existing = get_page_by_path($path);
        if ($existing) {
            $created[$slug] = (int) $existing->ID;
            continue;
        }

        $id = wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => (string) $spec['title'],
            'post_name' => $slug,
            'post_content' => (string) $spec['content'],
            'post_excerpt' => (string) ($spec['excerpt'] ?? ''),
            'post_parent' => $parent_id,
            'menu_order' => (int) ($spec['menu_order'] ?? 0),
        ], true);

        if (!is_wp_error($id) && $id) {
            $created[$slug] = (int) $id;
        }
    }

    // フロントページ設定
    if (!empty($created['home'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', (int) $created['home']);
    }

    return $created;
}

/**
 * @return array<string, array{title: string, content: string, excerpt?: string, parent?: string, menu_order?: int}>
 */
function sale_default_page_specs(string $brand): array
{
    $calendar = <<<HTML
<!-- wp:heading {"level":1,"className":"sale-cal__title"} -->
<h1 class="wp-block-heading sale-cal__title">セールカレンダー</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"sale-cal__lead"} -->
<p class="sale-cal__lead">月の見通し用です。同じ日に複数モールのセールが重なるかどうかも、ここなら横断で確認できます。</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[sale_calendar]
<!-- /wp:shortcode -->
HTML;

    $notes = <<<HTML
<!-- wp:heading {"level":1,"className":"sale-cal__title"} -->
<h1 class="wp-block-heading sale-cal__title">ガイド</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"sale-cal__lead"} -->
<p class="sale-cal__lead">サイトの使い方と、カテゴリごとのセールの見方です。</p>
<!-- /wp:paragraph -->

<!-- wp:shortcode -->
[sale_notes_index]
<!-- /wp:shortcode -->
HTML;

    $how = <<<HTML
<!-- wp:heading {"level":1,"className":"sale-cal__title"} -->
<h1 class="wp-block-heading sale-cal__title">このサイトの使い方</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"sale-cal__lead"} -->
<p class="sale-cal__lead">開催中の見方、店舗ページ、カレンダーの使い方を短く説明します。</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>このサイトは、各ショップの「セールがいつからいつまでか」を一覧で確認するためのものです。商品の値引き額や最安値は扱いません。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">トップ（開催中）</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>いま開催中のセールと、これから始まるセールを並べています。カテゴリで絞ると、メガEC・韓国・ファッション・暮らしなど見たい系統だけにできます。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">店舗ページ</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>気になるショップ名を開くと、その店だけの日程ハブになります。ページ上部に「次回のセール」があり、未発表のときはその旨を表示します。過去の開催も直近分を残せます。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">カレンダー</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>月単位で、どの日にどのセールが重なっているかを見られます。予定を立てたいときに使ってください。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">リンクについて</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>ショップへのボタンは、アフィリエイトリンクまたは公式サイトへつながります。表示されている条件の最終確認は、必ず各ショップ側で行ってください。</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/notes/">ガイド一覧へ</a></p>
<!-- /wp:paragraph -->
HTML;

    $mega = <<<HTML
<!-- wp:heading {"level":1,"className":"sale-cal__title"} -->
<h1 class="wp-block-heading sale-cal__title">メガECのセールの追いかけ方</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"sale-cal__lead"} -->
<p class="sale-cal__lead">楽天・Amazon・Yahoo!ショッピングなど、大型モールのセール期間の見方です。</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>楽天市場・Amazon・Yahoo!ショッピングなどのメガECは、大型セールが定期的に行われます。このサイトでは「攻略法」ではなく、<strong>開催期間を横断して追う</strong>ための見方を整理します。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">まず見ること</h2>
<!-- /wp:heading -->
<!-- wp:list -->
<ul>
<li>いま開催中か、まもなく始まるか</li>
<li>開始・終了の日時（深夜終わりなど、終わり方に注意）</li>
<li>店舗ページに次回が載っているか</li>
</ul>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">メガECを追うときのこつ</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>同じ時期に複数モールで大型企画が重なることがあります。トップのカテゴリ「総合EC」やカレンダーで月を眺めると、重なりが把握しやすいです。</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>ポイント倍率やエントリー条件は回ごとに変わります。当サイトの一言補足は目安であり、最新条件は各モールの公式ページで確認してください。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">関連ページ</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><a href="/shops/?sale_cat=general_ec">総合ECの店舗一覧</a> / <a href="/sale-list/?sale_cat=general_ec">総合ECのセール一覧</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/notes/">ガイド一覧へ</a></p>
<!-- /wp:paragraph -->
HTML;

    $korea = <<<HTML
<!-- wp:heading {"level":1,"className":"sale-cal__title"} -->
<h1 class="wp-block-heading sale-cal__title">韓国コスメ・ファッションのセールの見方</h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"sale-cal__lead"} -->
<p class="sale-cal__lead">韓国系ショップやファッション・美容ECのセール期間を追うときのポイントです。</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>韓国コスメやファッション系ショップは、モール横断セールとは別に、ブランド・ショップ単体の期間限定企画が多いのが特徴です。見逃しやすい分、店舗ページで「次回」と履歴を見る使い方が向いています。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">おすすめの見方</h2>
<!-- /wp:heading -->
<!-- wp:list {"ordered":true} -->
<ol>
<li>気になるショップを店舗一覧から開く</li>
<li>開催中・これから・最近のセールを確認する</li>
<li>必要ならカレンダーで同月の他店も眺める</li>
</ol>
<!-- /wp:list -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">注意点</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>送料・関税・クーポンの併用条件などはショップごとに異なります。当サイトは期間の把握が目的なので、購入前の条件確認は公式側で行ってください。</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">関連ページ</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><a href="/shops/?sale_cat=cosmetics">コスメの店舗</a> / <a href="/shops/?sale_cat=fashion">ファッションの店舗</a></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/notes/">ガイド一覧へ</a></p>
<!-- /wp:paragraph -->
HTML;

    return [
        'home' => [
            'title' => $brand,
            'content' => '',
            'menu_order' => 0,
        ],
        'sale-list' => [
            'title' => 'SALE LIST',
            'content' => '',
            'menu_order' => 5,
        ],
        'about' => [
            'title' => 'このサイトについて',
            'content' => '',
            'menu_order' => 10,
        ],
        'privacy' => [
            'title' => 'プライバシーポリシー',
            'content' => '',
            'menu_order' => 20,
        ],
        'terms' => [
            'title' => '利用規約',
            'content' => '',
            'menu_order' => 25,
        ],
        'contact' => [
            'title' => 'お問い合わせ',
            'content' => '',
            'menu_order' => 30,
        ],
        'shops' => [
            'title' => 'SHOPS',
            'content' => '',
            'menu_order' => 40,
        ],
        'calendar' => [
            'title' => 'セールカレンダー',
            'content' => $calendar,
            'menu_order' => 50,
        ],
        'notes' => [
            'title' => 'ガイド',
            'content' => $notes,
            'menu_order' => 60,
        ],
        'how-to-use' => [
            'title' => 'このサイトの使い方',
            'content' => $how,
            'excerpt' => '開催中の見方、店舗ページ、カレンダーの使い方を短く説明します。',
            'parent' => 'notes',
            'menu_order' => 1,
        ],
        'mega-ec-sales' => [
            'title' => 'メガECのセールの追いかけ方',
            'content' => $mega,
            'excerpt' => '楽天・Amazon・Yahoo!ショッピングなど、大型モールのセール期間の見方です。',
            'parent' => 'notes',
            'menu_order' => 2,
        ],
        'korea-fashion-beauty' => [
            'title' => '韓国コスメ・ファッションのセールの見方',
            'content' => $korea,
            'excerpt' => '韓国系ショップやファッション・美容ECのセール期間を追うときのポイントです。',
            'parent' => 'notes',
            'menu_order' => 3,
        ],
    ];
}
