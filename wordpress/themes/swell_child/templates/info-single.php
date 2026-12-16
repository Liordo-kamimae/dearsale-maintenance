<?php
/**
 * /info/{投稿ID}/ — お知らせ詳細
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function () {
    the_post();
    sale_render_breadcrumbs([
        ['label' => 'INFO', 'url' => get_post_type_archive_link('info')],
        ['label' => get_the_title(), 'url' => ''],
    ]);
    sale_render_page_header(
        get_the_title(),
        '',
        ['updated_iso' => get_post_modified_time('c', true), 'pr' => false]
    );
    ?>
<article class="sale-cal__sub-section sale-cal__prose sale-cal__info-body">
  <?php the_content(); ?>
</article>
<p class="sale-cal__info-back"><a class="sale-cal__text-link" href="<?php echo esc_url(get_post_type_archive_link('info')); ?>">お知らせ一覧へ &gt;</a></p>
    <?php
});
