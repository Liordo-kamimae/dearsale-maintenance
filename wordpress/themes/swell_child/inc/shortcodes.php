<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 固定ページ本文・テンプレから呼ぶ動的パーツ。
 *
 * [sale_contact_form]
 * [sale_calendar] [sale_notes_index]
 */

/** 旧固定ページ本文に残る、テンプレ化で不要になったタグ。生テキストが出ないよう空で登録する。 */
const SALE_LEGACY_SHORTCODES = [
    'sale_store_count',
    'sale_category_chips',
    'sale_campaign_lists',
    'sale_home_preview',
    'sale_featured_stores',
    'sale_browse_store_list',
    'sale_stores_directory',
];

add_action('init', static function (): void {
    add_shortcode('sale_calendar', 'sale_sc_calendar');
    add_shortcode('sale_contact_form', 'sale_sc_contact_form');
    add_shortcode('sale_notes_index', 'sale_sc_notes_index');
    foreach (SALE_LEGACY_SHORTCODES as $tag) {
        add_shortcode($tag, '__return_empty_string');
    }
});

/**
 * ショートコード出力をバッファして返す。
 */
function sale_sc_capture(callable $fn): string
{
    ob_start();
    $fn();
    return (string) ob_get_clean();
}

/**
 * カレンダー用カテゴリチップ（タグは月一覧では使わない）。
 */
function sale_render_calendar_chips(string $category, string $ym): void
{
    $base_url = home_url('/calendar/');
    $cats = array_merge(['all' => 'すべて'], sale_category_labels());
    ?>
<nav class="sale-cal__chips" aria-label="カテゴリ">
    <?php foreach ($cats as $key => $label) :
        $args = sale_filter_query_args($key, [], $ym);
        $url = $args ? add_query_arg($args, $base_url) : $base_url;
        $active = $category === $key ? ' is-active' : '';
        ?>
  <a class="sale-cal__chip<?php echo esc_attr($active); ?>" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
</nav>
    <?php
}



function sale_sc_calendar(): string
{
    $ym = isset($_GET['ym']) ? sanitize_text_field(wp_unslash($_GET['ym'])) : '';
    $category = sale_request_category();

    try {
        if (preg_match('/^(\d{4})-(\d{2})$/', $ym, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
        } else {
            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
            $year = (int) $now->format('Y');
            $month = (int) $now->format('n');
        }
        $cursor = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month), new DateTimeZone('Asia/Tokyo'));
    } catch (Exception $e) {
        $cursor = new DateTimeImmutable('first day of this month', new DateTimeZone('Asia/Tokyo'));
        $year = (int) $cursor->format('Y');
        $month = (int) $cursor->format('n');
    }

    $prev = $cursor->modify('-1 month');
    $next = $cursor->modify('+1 month');
    $campaigns = sale_fetch_campaigns_for_month($year, $month, $category === 'all' ? null : $category);

    return sale_sc_capture(static function () use ($cursor, $prev, $next, $campaigns, $category, $year, $month, $ym): void {
        $prev_url = add_query_arg(sale_filter_query_args($category, '', $prev->format('Y-m')), home_url('/calendar/'));
        $next_url = add_query_arg(sale_filter_query_args($category, '', $next->format('Y-m')), home_url('/calendar/'));
        ?>
<div class="sale-cal__cal-nav">
  <a class="sale-cal__button sale-cal__button--ghost" href="<?php echo esc_url($prev_url); ?>">前月</a>
  <p class="sale-cal__cal-label"><?php echo esc_html($cursor->format('Y年n月')); ?></p>
  <a class="sale-cal__button sale-cal__button--ghost" href="<?php echo esc_url($next_url); ?>">翌月</a>
</div>

        <?php sale_render_calendar_chips($category, $ym); ?>

        <?php if (is_wp_error($campaigns)) : ?>
  <p class="sale-cal__error"><?php echo esc_html($campaigns->get_error_message()); ?></p>
        <?php elseif (!$campaigns) : ?>
  <p class="sale-cal__empty">この月に重なる公開セールはありません。</p>
        <?php else :
            $by_day = [];
            $days_in_month = (int) $cursor->format('t');
            foreach ($campaigns as $c) {
                try {
                    $start = (new DateTimeImmutable((string) $c['starts_at']))->setTimezone(new DateTimeZone('Asia/Tokyo'));
                    $end = (new DateTimeImmutable((string) $c['ends_at']))->setTimezone(new DateTimeZone('Asia/Tokyo'));
                } catch (Exception $e) {
                    continue;
                }
                for ($d = 1; $d <= $days_in_month; $d++) {
                    $day = $cursor->setDate($year, $month, $d);
                    $day_start = $day->setTime(0, 0, 0);
                    $day_end = $day->setTime(23, 59, 59);
                    if ($start <= $day_end && $end > $day_start) {
                        $by_day[$d][] = $c;
                    }
                }
            }
            ?>
  <div class="sale-cal__month-list">
            <?php for ($d = 1; $d <= $days_in_month; $d++) :
                $items = $by_day[$d] ?? [];
                if (!$items) {
                    continue;
                }
                $day_dt = $cursor->setDate($year, $month, $d);
                $weekdays = ['日', '月', '火', '水', '木', '金', '土'];
                $w = $weekdays[(int) $day_dt->format('w')];
                ?>
    <section class="sale-cal__day-block">
      <h2 class="sale-cal__day-title"><?php echo esc_html($day_dt->format('n/j')); ?>（<?php echo esc_html($w); ?>）</h2>
      <ul class="sale-cal__list">
                <?php foreach ($items as $c) : ?>
          <li class="sale-cal__row">
            <div class="sale-cal__row-main sale-cal__links-plain">
              <div class="sale-cal__meta">
                <span class="sale-cal__muted"><?php echo esc_html((string) ($c['store_name'] ?? '')); ?></span>
              </div>
              <h3 class="sale-cal__row-title">
                <a href="<?php echo esc_url(sale_campaign_url($c)); ?>"><?php echo esc_html((string) ($c['title'] ?? '')); ?></a>
              </h3>
              <p class="sale-cal__muted"><?php echo esc_html(sale_format_campaign_range($c)); ?></p>
            </div>
          </li>
                <?php endforeach; ?>
      </ul>
    </section>
            <?php endfor; ?>
  </div>
        <?php endif;
    });
}


function sale_sc_contact_form(): string
{
    $status = isset($_GET['contact']) ? sanitize_key(wp_unslash($_GET['contact'])) : '';
    $msg_sent = function_exists('sale_contact_option') ? sale_contact_option('contact_msg_sent') : '送信しました。';
    $msg_invalid = function_exists('sale_contact_option') ? sale_contact_option('contact_msg_invalid') : '入力内容を確認してください。';
    $msg_error = function_exists('sale_contact_option') ? sale_contact_option('contact_msg_error') : '送信に失敗しました。';
    $btn = function_exists('sale_contact_option') ? sale_contact_option('contact_btn_label') : '送信する';

    return sale_sc_capture(static function () use ($status, $msg_sent, $msg_invalid, $msg_error, $btn): void {
        if ($status === 'sent') :
            ?>
  <p class="sale-cal__empty sale-cal__form-message"><?php echo esc_html($msg_sent); ?></p>
        <?php elseif ($status === 'invalid') : ?>
  <p class="sale-cal__error sale-cal__form-message"><?php echo esc_html($msg_invalid); ?></p>
        <?php elseif ($status === 'error') : ?>
  <p class="sale-cal__error sale-cal__form-message"><?php echo esc_html($msg_error); ?></p>
        <?php endif; ?>

<form class="sale-cal__form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <input type="hidden" name="action" value="sale_contact" />
  <?php wp_nonce_field('sale_contact', 'sale_contact_nonce'); ?>

  <p class="sale-cal__hp" aria-hidden="true">
    <label>会社名<input type="text" name="sale_company" value="" tabindex="-1" autocomplete="off" /></label>
  </p>

  <div class="sale-cal__field sale-cal__field--radios" role="radiogroup" aria-labelledby="sale-type-label">
    <span id="sale-type-label">お問い合わせの種類</span>
    <label class="sale-cal__radio">
      <input type="radio" name="sale_type" value="情報の誤り・修正依頼" required checked />
      <span>情報の誤り・修正依頼</span>
    </label>
    <label class="sale-cal__radio">
      <input type="radio" name="sale_type" value="掲載内容について" />
      <span>掲載内容について（ショップ・セール情報の掲載依頼など）</span>
    </label>
    <label class="sale-cal__radio">
      <input type="radio" name="sale_type" value="ご意見・ご要望" />
      <span>サイトへのご意見・ご要望</span>
    </label>
    <label class="sale-cal__radio">
      <input type="radio" name="sale_type" value="その他" />
      <span>その他</span>
    </label>
  </div>

  <label class="sale-cal__field">
    <span>メールアドレス</span>
    <input type="email" name="sale_email" inputmode="email" autocomplete="email" autocapitalize="off" spellcheck="false" required />
  </label>

  <label class="sale-cal__field">
    <span>お問い合わせ内容</span>
    <textarea name="sale_body" rows="8" required></textarea>
  </label>

  <label class="sale-cal__consent">
    <input type="checkbox" name="sale_consent" value="1" required />
    <span><a href="<?php echo esc_url(home_url('/privacy/')); ?>" target="_blank" rel="noopener">プライバシーポリシー</a>に同意する</span>
  </label>

  <button type="submit" class="sale-cal__button"><?php echo esc_html($btn); ?></button>
</form>
        <?php
    });
}

function sale_sc_notes_index(): string
{
    $parent = get_page_by_path('notes');
    if (!$parent) {
        return '<p class="sale-cal__empty">ガイドページがまだありません。</p>';
    }

    $children = get_posts([
        'post_type' => 'page',
        'post_parent' => (int) $parent->ID,
        'post_status' => 'publish',
        'orderby' => 'menu_order title',
        'order' => 'ASC',
        'numberposts' => 50,
    ]);

    if (!$children) {
        return '<p class="sale-cal__empty">ガイド記事がありません。</p>';
    }

    return sale_sc_capture(static function () use ($children): void {
        ?>
<ul class="sale-cal__list">
        <?php foreach ($children as $child) :
            $lead = has_excerpt($child) ? get_the_excerpt($child) : wp_trim_words(wp_strip_all_tags((string) $child->post_content), 36, '…');
            ?>
  <li class="sale-cal__row">
    <div class="sale-cal__row-main sale-cal__links-plain">
      <h2 class="sale-cal__row-title">
        <a href="<?php echo esc_url(get_permalink($child)); ?>"><?php echo esc_html(get_the_title($child)); ?></a>
      </h2>
      <p class="sale-cal__muted"><?php echo esc_html($lead); ?></p>
    </div>
    <a class="sale-cal__text-link" href="<?php echo esc_url(get_permalink($child)); ?>">読む</a>
  </li>
        <?php endforeach; ?>
</ul>
        <?php
    });
}
