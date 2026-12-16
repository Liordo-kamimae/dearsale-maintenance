<?php
/**
 * お知らせ（INFO）。カスタム投稿タイプ `info`。
 *
 * - 管理画面の左メニュー「お知らせ」から、通常の投稿と同じエディタで書ける（プラグイン不要）
 * - 一覧 /info/、詳細 /info/{投稿ID}/（ID は変わらないのでタイトルを直しても URL が変わらない）
 * - 公開した投稿は、テーマ独自のサイトマップ（inc/seo.php の Sale_Sitemap_Provider）に載る
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', static function (): void {
    register_post_type('info', [
        'labels' => [
            'name' => 'お知らせ',
            'singular_name' => 'お知らせ',
            'add_new' => '新規追加',
            'add_new_item' => 'お知らせを追加',
            'edit_item' => 'お知らせを編集',
            'new_item' => '新しいお知らせ',
            'view_item' => 'お知らせを表示',
            'search_items' => 'お知らせを検索',
            'not_found' => 'お知らせはまだありません',
            'all_items' => 'お知らせ一覧',
            'menu_name' => 'お知らせ',
        ],
        'public' => true,
        'has_archive' => 'info',
        'rewrite' => ['slug' => 'info', 'with_front' => false],
        'show_in_rest' => true, // ブロックエディタで書く
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
        'menu_position' => 5,
        'menu_icon' => 'dashicons-megaphone',
        'show_in_nav_menus' => false,
    ]);
}, 5);

/** 詳細 URL を /info/{投稿ID}/ にする（公開済みのみ。下書きのプレビューは標準のまま）。 */
add_filter('post_type_link', static function (string $link, WP_Post $post): string {
    if ($post->post_type !== 'info' || $post->post_status !== 'publish') {
        return $link;
    }
    return home_url('/info/' . (int) $post->ID . '/');
}, 10, 2);

add_action('init', static function (): void {
    add_rewrite_rule('^info/([0-9]+)/?$', 'index.php?post_type=info&p=$matches[1]', 'top');
}, 6);

/** 書き換えルールを一度だけ更新（ルールを変えたら VERSION を上げる）。 */
add_action('init', static function (): void {
    $version = '1';
    if (get_option('sale_info_rewrite_version') !== $version) {
        flush_rewrite_rules(false);
        update_option('sale_info_rewrite_version', $version);
    }
}, 99);

/** 一覧は1ページ20件。 */
add_action('pre_get_posts', static function (WP_Query $query): void {
    if (!is_admin() && $query->is_main_query() && $query->is_post_type_archive('info')) {
        $query->set('posts_per_page', 20);
    }
});

/** 下層ページと同じテンプレ枠にする。 */
add_filter('template_include', static function (string $template): string {
    $file = '';
    if (is_singular('info')) {
        $file = 'info-single.php';
    } elseif (is_post_type_archive('info')) {
        $file = 'info-archive.php';
    }
    if ($file === '') {
        return $template;
    }
    $custom = get_stylesheet_directory() . '/templates/' . $file;
    return file_exists($custom) ? $custom : $template;
}, 30);

/** meta description（抜粋があればそれ、なければ本文の冒頭）。 */
function sale_info_meta_description(): string
{
    if (is_post_type_archive('info')) {
        return (function_exists('sale_brand_name') ? sale_brand_name() : 'DEAR SALE.') . ' からのお知らせを掲載しています。サイトの更新情報や新たに追加したショップ、サービスに関する最新情報はこちらからご確認ください。';
    }
    if (is_singular('info')) {
        $post = get_post();
        if ($post instanceof WP_Post) {
            $text = trim((string) $post->post_excerpt);
            if ($text === '') {
                $text = wp_strip_all_tags(strip_shortcodes((string) $post->post_content));
            }
            $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
            return mb_strimwidth($text, 0, 120, '…');
        }
    }
    return '';
}

/**
 * お知らせの行リスト（トップの INFO と同じデザイン）。
 *
 * @param WP_Post[] $posts
 */
function sale_render_info_rows(array $posts, string $box_class = ''): void
{
    ?>
<div class="sale-cal__home-info-box <?php echo esc_attr($box_class); ?>">
  <ul class="sale-cal__home-info-list sale-cal__links-plain">
    <?php foreach ($posts as $post) :
        $parts = sale_home_info_date_parts($post);
        ?>
      <li>
        <a href="<?php echo esc_url(get_permalink($post)); ?>">
          <span class="sale-cal__home-info-date">
            <?php echo esc_html($parts['date']); ?>
            <?php if ($parts['dow'] !== '') : ?>
              <span class="sale-cal__home-info-dow"><?php echo esc_html($parts['dow']); ?></span>
            <?php endif; ?>
          </span>
          <span class="sale-cal__home-info-label"><?php echo esc_html(get_the_title($post)); ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
    <?php
}

/**
 * お知らせ一覧用の行リスト（PAST SALE などと同じ rows--lines デザイン）。
 * 並びは 日付 → タイトル → 右端の矢印。
 *
 * @param WP_Post[] $posts
 */
function sale_render_info_archive_rows(array $posts): void
{
    ?>
<ul class="sale-cal__rows sale-cal__rows--lines sale-cal__info-rows">
  <?php foreach ($posts as $post) :
      $parts = sale_home_info_date_parts($post);
      ?>
    <li>
      <a class="sale-cal__rows-link" href="<?php echo esc_url(get_permalink($post)); ?>">
        <span class="sale-cal__rows-date">
          <?php echo esc_html($parts['date']); ?>
          <?php if ($parts['dow'] !== '') : ?>
            <span class="sale-cal__home-info-dow"><?php echo esc_html($parts['dow']); ?></span>
          <?php endif; ?>
        </span>
        <span class="sale-cal__rows-title"><?php echo esc_html(get_the_title($post)); ?></span>
        <span class="sale-cal__rows-chevron" aria-hidden="true"></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
    <?php
}
