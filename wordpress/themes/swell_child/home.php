<?php
/**
 * Blog posts index — このサイトでは固定フロントを使う。
 * 投稿一覧が指定された場合も sale 枠で本文相当を出す。
 */
if (!defined('ABSPATH')) {
    exit;
}

if (is_front_page()) {
    require get_stylesheet_directory() . '/front-page.php';
    return;
}

sale_render_with_swell(static function () {
    echo '<section class="sale-cal__hero"><h1 class="sale-cal__title">記事</h1></section>';
    if (have_posts()) {
        echo '<ul class="sale-cal__list">';
        while (have_posts()) {
            the_post();
            echo '<li class="sale-cal__row"><div class="sale-cal__row-main sale-cal__links-plain">';
            echo '<h2 class="sale-cal__row-title"><a href="' . esc_url(get_permalink()) . '">' . esc_html(get_the_title()) . '</a></h2>';
            echo '</div></li>';
        }
        echo '</ul>';
    } else {
        echo '<p class="sale-cal__empty">記事がありません。</p>';
    }
});
