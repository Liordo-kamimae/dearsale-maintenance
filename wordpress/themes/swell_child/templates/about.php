<?php
/**
 * /about/
 * 本文はこのファイルに直接書く（固定ページ本文は使わない）。
 */
if (!defined('ABSPATH')) {
    exit;
}

sale_render_with_swell(static function () {
    sale_render_breadcrumbs([
        ['label' => 'ABOUT', 'url' => ''],
    ]);
    ?>
<header class="sale-cal__store-top sale-cal__about-top">
  <h1 class="sale-cal__about-title">ALL SALES,<br class="sale-mv-br">ONE PLACE.</h1>
</header>

<div class="sale-cal__page-body">
  <section class="sale-cal__sub-section">
    <p>ようこそ、<?php echo esc_html(sale_brand_name()); ?> へ。</p>
    <p><?php echo esc_html(sale_brand_name()); ?> は、さまざまなショップのセールやキャンペーン情報をひとつの場所に集めた、ショッピングのための情報ポータルサイトです。<br>
    お気に入りのショップから、まだ知らなかったブランドまで、お得なタイミングをひと目で見渡すことができる便利なサービスを目指しています。</p>
  </section>

  <section class="sale-cal__sub-section">
    <?php sale_render_sub_heading('OUR STORY'); ?>
    <p class="sale-cal__page-quote">「お気に入りのブランド、次のセールはいつだろう…」<br>
    「そろそろ買いたいと思っていたのに、気づけば昨日で終わっていた…」</p>
    <p>そんな経験はありませんか？</p>
    <p>お得に買えるタイミングを知りたいだけなのに、ショップごとの公式サイトを見に行ったり、届いたメルマガを探したり。気づかないうちに、セール情報を追いかけることがちょっとした手間になっている。</p>
    <p><strong>もっと気軽に、もっと自然に、買いどきを知ることができたら…。</strong></p>
    <p>そんな思いから、<?php echo esc_html(sale_brand_name()); ?> は生まれました。</p>
    <p>ファッションやコスメ、インテリア、日用品まで。いつも利用しているショップや、気になっていたブランドのセール・キャンペーン情報をここに集約。</p>
    <p>いくつものサイトを巡ったり、情報を探し回ったりする必要はありません。<?php echo esc_html(sale_brand_name()); ?> を開けば、<strong>いま開催されているセールはもちろん、これから始まるセールもひと目で確認</strong>できます。</p>
    <p>欲しかったものを、少しお得に。<br>
    いつもの買い物に、ちょっとした楽しみを。</p>
    <p>お得なタイミングを逃さず、自分らしいペースでショッピングを楽しめるように。<br>
    <?php echo esc_html(sale_brand_name()); ?> は、あなたの毎日の買い物にそっと寄り添う存在でありたいと考えています。</p>
  </section>

  <section class="sale-cal__sub-section">
    <?php sale_render_sub_heading('WHAT WE LIST'); ?>
    <p><?php echo esc_html(sale_brand_name()); ?> では、さまざまなショップが実施するセールやキャンペーンの中から、<strong>開催期間が明確で、チェックしておきたいお得な情報を選んで掲載</strong>しています。</p>
    <p>大切にしているのは、<b>情報の多さよりも、見やすさと分かりやすさ。</b>毎日のように繰り返される小さな企画まで並べるのではなく、カレンダーを見たときに「これはチェックしておきたい」と思える情報をお届けするため、独自の基準を設けています。</p>
    <div class="sale-cal__list-cards">
      <div class="sale-cal__list-card sale-cal__list-card--yes">
        <h3 class="sale-cal__sale-h3">掲載するセール・キャンペーン</h3>
        <ul class="sale-cal__check-list">
          <li>開催期間が明確に決まっている、期間限定のセールやキャンペーン</li>
          <li>全品〇％OFFや全品ポイントアップなど、割引内容やお得な条件が分かりやすい企画</li>
          <li>年に数回開催される大型セールや、見逃したくない特別なセール</li>
          <li>無料会員登録だけで誰でも参加できる、会員限定セール</li>
          <li>割引率や対象商品などに魅力があり、チェックする価値のある期間限定企画</li>
        </ul>
      </div>
      <div class="sale-cal__list-card sale-cal__list-card--no">
        <h3 class="sale-cal__sale-h3">掲載しないセール・キャンペーン</h3>
        <ul class="sale-cal__check-list">
          <li>送料無料・ラッピング無料・ノベルティ配布など、商品自体の割引を伴わない特典</li>
          <li>日替わりや毎週繰り返される、短期間のタイムセールや定期企画</li>
          <li>個別商品の値下げや、商品ごとに価格が異なる不定期の値下げ情報</li>
          <li>クレジットカード入会・新規会員特典・決済サービス登録など、商品の購入とは別の条件が必要な企画</li>
          <li>有料会員・特定の会員ステージ・審査など、参加できる人が限られる企画</li>
        </ul>
      </div>
    </div>
    <h3 class="sale-cal__sale-h3">掲載について</h3>
    <p>すべての情報が、上記の基準に当てはまるとは限りません。開催頻度や割引内容、対象商品などを確認しながら、掲載するかどうかを判断しています。</p>
    <p>また、ひとつのセールに含まれる関連企画やコーナー別のキャンペーンは、原則として個別に分けず、ひとつの情報としてまとめて掲載します。</p>
    <p><?php echo esc_html(sale_brand_name()); ?> は、情報をただ並べるのではなく、<b>必要な情報をすっきりと見渡せる場所</b>でありたいと考えています。</p>
  </section>

  <section class="sale-cal__sub-section">
    <?php sale_render_sub_heading('NOTES'); ?>
    <p><?php echo esc_html(sale_brand_name()); ?> は各ショップと公式に提携・連携しているサービスではなく、公開情報をもとに独自に収集・編集したセール情報を掲載しています。そのため、内容に誤りがある場合や、開催期間・条件が予告なく変更される場合があります。</p>
    <p>掲載情報の正確性・完全性を保証するものではありませんので、ご購入の際は必ず各ショップの公式サイトや店舗にて最新情報をお確かめください。当サイトをご利用の前に必ず<a href="<?php echo esc_url(home_url('/terms/')); ?>">利用規約</a>をご確認ください。</p>
  </section>

  <section class="sale-cal__sub-section">
    <h2 class="sale-cal__about-title sale-cal__about-title--section">ENJOY YOUR SMART SHOPPING.</h2>
    <p>いま開催中の企画をまとめて見るなら「SALE LIST」、お目当てのお店から探すなら「SHOPS」へ。<br>
    それでは、<?php echo esc_html(sale_brand_name()); ?> でのセール探しをどうぞお楽しみください！</p>
    <div class="sale-cal__page-actions">
      <?php
      sale_render_more_cta(['url' => home_url('/sale-list/'), 'label' => 'SALE LIST']);
      sale_render_more_cta(['url' => home_url('/shops/'), 'label' => 'SHOPS']);
      ?>
    </div>
  </section>
</div>
    <?php
});
