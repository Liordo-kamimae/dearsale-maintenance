<?php
/**
 * Top page — mock layout
 */

if (!defined('ABSPATH')) {
    exit;
}

$all_stores = sale_fetch_stores(null);
$campaigns_raw = sale_fetch_campaigns(null);
$store_count = is_array($all_stores) ? count($all_stores) : 0;
$split = ['active' => [], 'upcoming' => [], 'ended' => []];

if (!is_wp_error($campaigns_raw) && is_array($campaigns_raw)) {
    $split = sale_split_campaigns(sale_filter_public_campaigns($campaigns_raw));
}
?>

<?php if (is_wp_error($campaigns_raw)) : ?>
  <p class="sale-cal__error sale-cal__inner"><?php echo esc_html($campaigns_raw->get_error_message()); ?></p>
<?php endif; ?>

<section class="sale-cal__band sale-cal__band--white sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php
    sale_render_open_now($split['active'], [
        'limit' => 8,
        'show_store' => true,
        'empty_text' => '現在実施されているセールはありません。',
        'lead' => "いま開催中のセールを終了が近い順に表示しています。\n気になるセールを見つけて、さっそくチェック。",
    ]);
    ?>
    <?php sale_render_more_cta(['class' => 'sale-cal__more-cta--band']); ?>
  </div>
</section>

<section class="sale-cal__band sale-cal__band--alt sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php
    sale_render_upcoming_panel($split['upcoming'], [
        'limit' => 5,
        'show_store' => true,
        'show_icon' => false,
        'lead' => "これから始まる注目のセールをピックアップ。\n気になるショップを見つけて、スタートに備えよう。",
    ]);
    ?>
  </div>
</section>

<?php sale_render_parallax_band(); ?>

<section class="sale-cal__band sale-cal__band--white sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php
    if (is_array($all_stores)) {
        sale_render_shop_list($all_stores, [
            'lead' => "お気に入りのブランドをカテゴリ別に一覧表示。\n開催中のセールから過去の開催実績までまとめてチェック。",
        ]);
    }
    ?>
  </div>
</section>

<section class="sale-cal__band sale-cal__band--alt sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php sale_render_home_search(); ?>
  </div>
</section>

<section class="sale-cal__band sale-cal__band--white sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php sale_render_home_info(); ?>
  </div>
</section>
