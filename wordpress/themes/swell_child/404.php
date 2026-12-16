<?php
/**
 * 404 — トップと同じ帯レイアウトで復帰導線を置く
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function (): void {
    $all_stores = function_exists('sale_fetch_stores') ? sale_fetch_stores(null) : null;
    ?>
<section class="sale-cal__band sale-cal__band--white sale-cal__bleed">
  <div class="sale-cal__inner">
    <section class="sale-cal__404">
      <?php
        sale_render_section_heading('404', [
            'tag' => 'h1',
            'lead' => "お探しのページは見つかりませんでした。\nURLが変わったか、削除された可能性があります。トップや検索、店舗一覧から探せます。",
        ]);
        ?>
      <p class="sale-cal__actions sale-cal__404-actions">
        <a class="sale-cal__button" href="<?php echo esc_url(home_url('/')); ?>">TOPへ</a>
        <a class="sale-cal__button sale-cal__button--ghost" href="<?php echo esc_url(home_url('/sale-list/')); ?>">SALE LIST</a>
        <a class="sale-cal__button sale-cal__button--ghost" href="<?php echo esc_url(home_url('/shops/')); ?>">SHOPS</a>
      </p>
    </section>
  </div>
</section>

<section class="sale-cal__band sale-cal__band--alt sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php sale_render_home_search(); ?>
  </div>
</section>

<section class="sale-cal__band sale-cal__band--white sale-cal__bleed">
  <div class="sale-cal__inner">
    <?php
    if (is_array($all_stores) && $all_stores && function_exists('sale_render_shop_list')) {
        sale_render_shop_list($all_stores);
    }
    ?>
  </div>
</section>
    <?php
});
