<?php
/**
 * Google タグマネージャー（GTM）。GA4 の測定は GTM 側で設定する。
 *
 * - 本番ドメイン（dearsale.com）でだけ出力する。ステージング（sale.liordo.jp）などでは出さない。
 * - ログイン中（管理者・編集者）のアクセスは計測しない。
 */

if (!defined('ABSPATH')) {
    exit;
}

const SALE_GTM_CONTAINER_ID = 'GTM-MBSP3Z5D';

/** 計測タグを出す環境か。本番ドメインのときだけ true。 */
function sale_gtm_enabled(): bool
{
    if (is_user_logged_in()) {
        return false;
    }
    $host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host);
    return (bool) apply_filters('sale_gtm_enabled', $host === 'dearsale.com');
}

// <head> のできるだけ上
add_action('wp_head', static function (): void {
    if (!sale_gtm_enabled()) {
        return;
    }
    ?>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','<?php echo esc_js(SALE_GTM_CONTAINER_ID); ?>');</script>
<!-- End Google Tag Manager -->
    <?php
}, 1);

// <body> の直後
add_action('wp_body_open', static function (): void {
    if (!sale_gtm_enabled()) {
        return;
    }
    ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr(SALE_GTM_CONTAINER_ID); ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
    <?php
}, 1);
