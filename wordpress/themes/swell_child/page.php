<?php
/**
 * 固定ページ — 管理画面の本文 + ショートコードを sale-cal 枠で表示
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function (): void {
    while (have_posts()) {
        the_post();

        if (!is_front_page()) {
            $crumbs = [];
            $ancestors = array_reverse(get_post_ancestors(get_the_ID()));
            foreach ($ancestors as $ancestor_id) {
                $crumbs[] = [
                    'label' => get_the_title($ancestor_id),
                    'url' => get_permalink($ancestor_id),
                ];
            }
            $crumbs[] = [
                'label' => get_the_title(),
                'url' => '',
            ];
            sale_render_breadcrumbs($crumbs);
        }

        echo '<div class="sale-cal__entry">';
        the_content();
        echo '</div>';
    }
});
