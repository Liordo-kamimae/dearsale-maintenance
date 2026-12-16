<?php
/**
 * /contact/
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function () {
    sale_render_breadcrumbs([
        ['label' => 'CONTACT', 'url' => ''],
    ]);
    sale_render_page_header(
        'お問い合わせ',
        esc_html(sale_brand_name()) . ' へのご質問やご連絡、ご意見・ご要望などがございましたら、こちらのフォームからお気軽にお知らせください。<br>'
        . '掲載情報の修正依頼や、新しいショップ・セール情報の掲載に関するご連絡もお待ちしています。<br><br>'
        . '内容によっては返信できない場合がございますので、あらかじめご了承ください。',
        ['lead_html' => true, 'meta' => false]
    );
    ?>
  <section class="sale-cal__sub-section">
    <?php echo do_shortcode('[sale_contact_form]'); ?>
  </section>
    <?php
});
