<?php
/**
 * /info/ — お知らせ一覧
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function () {
    sale_render_breadcrumbs([
        ['label' => 'INFO', 'url' => ''],
    ]);
    sale_render_page_header('お知らせ', '', ['meta' => false]);

    global $wp_query;
    $posts = is_array($wp_query->posts) ? $wp_query->posts : [];
    ?>
<section class="sale-cal__sub-section">
  <?php if (!$posts) : ?>
    <div class="sale-cal__rows sale-cal__rows--line sale-cal__rows--surface-alt sale-cal__rows--empty"><p>お知らせはまだありません。</p></div>
  <?php else : ?>
    <?php sale_render_info_archive_rows($posts); ?>
    <?php
    $links = paginate_links([
        'type' => 'array',
        'prev_text' => '‹',
        'next_text' => '›',
    ]);
    if ($links) : ?>
    <nav class="sale-cal__pagination" aria-label="ページ送り">
      <?php foreach ($links as $link) : ?>
        <?php echo wp_kses_post($link); ?>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
    <?php
});
