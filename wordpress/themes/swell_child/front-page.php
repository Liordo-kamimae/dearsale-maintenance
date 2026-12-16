<?php
/**
 * Front page — mock レイアウト（parts/sale-home.php）を常に使う。
 * カスタマイザーのメインビジュアルはそのまま。
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function (): void {
    require get_stylesheet_directory() . '/parts/sale-home.php';
});
