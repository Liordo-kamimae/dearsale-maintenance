<?php
/**
 * Google AdSense のコード（<head> 内）。
 *
 * - 本番ドメイン（dearsale.com）でだけ出力する。ステージング（sale.liordo.jp）などでは出さない。
 */

if (!defined('ABSPATH')) {
    exit;
}

const SALE_ADSENSE_CLIENT_ID = 'ca-pub-9018165380301568';

/** AdSense のコードを出す環境か。本番ドメインのときだけ true。 */
function sale_adsense_enabled(): bool
{
    $host = strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host);
    return (bool) apply_filters('sale_adsense_enabled', $host === 'dearsale.com');
}

add_action('wp_head', static function (): void {
    if (!sale_adsense_enabled()) {
        return;
    }
    ?>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?php echo esc_attr(SALE_ADSENSE_CLIENT_ID); ?>" crossorigin="anonymous"></script>
    <?php
}, 2);
