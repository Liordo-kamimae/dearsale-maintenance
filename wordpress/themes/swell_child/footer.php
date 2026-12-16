<?php
/**
 * 子テーマフッター — SWELL 標準フッターは出さず、Dear Sale フッターのみ。
 * （二重フッター防止）
 */
if (!defined('ABSPATH')) {
    exit;
}

// サイドバーは sale_render_with_swell() 側で出力済みのため、ここでは出さない
?>
</div>
<?php
$setting = class_exists('SWELL_Theme') ? SWELL_Theme::get_setting() : [];

if (class_exists('SWELL_Theme') && method_exists('SWELL_Theme', 'is_use') && SWELL_Theme::is_use('pjax')) {
    echo '</div>';
}

// フッター上の赤帯（全ページ・全幅）
if (function_exists('sale_render_active_ticker')) {
    sale_render_active_ticker();
}

if (function_exists('sale_render_site_footer')) {
    echo '<div class="sale-cal sale-cal--footer-wrap sale-cal__bleed">';
    sale_render_site_footer();
    echo '</div>';
}

if (class_exists('SWELL_Theme')) {
    if (has_nav_menu('fix_bottom_menu')) {
        $cache_key = !empty($setting['cache_bottom_menu']) ? 'fix_bottom_menu' : '';
        SWELL_Theme::get_parts('parts/footer/fix_menu', null, $cache_key);
    }
    SWELL_Theme::get_parts('parts/footer/fix_btns');
    SWELL_Theme::get_parts('parts/footer/modals');
}
?>
</div><!--/#all_wrapp-->
<?php
wp_footer();
if (!empty($setting['foot_code'])) {
    echo $setting['foot_code']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
?>
</body></html>
