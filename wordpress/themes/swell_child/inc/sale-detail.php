<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * セール詳細ページの「答え」部分（日程の回答・説明文・FAQ・構造化データ）。
 * 日程まわりは DB の開始・終了から機械的に作る。説明文と追加FAQは承認画面で人が確認したものだけを出す。
 */

function sale_detail_dt(string $iso): ?DateTimeImmutable
{
    if ($iso === '') {
        return null;
    }
    try {
        return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Asia/Tokyo'));
    } catch (Exception $e) {
        return null;
    }
}

/** 例: 2026年12月4日(金) 20:00（時刻が不明なら日付だけ） */
function sale_detail_format_full(?DateTimeImmutable $dt, bool $with_time): string
{
    if (!$dt) {
        return '';
    }
    $w = ['日', '月', '火', '水', '木', '金', '土'][(int) $dt->format('w')];
    $text = $dt->format('Y年n月j日') . "({$w})";
    return $with_time ? $text . ' ' . $dt->format('H:i') : $text;
}

/** 現在の状態。active / upcoming / ended */
function sale_detail_state(array $c): string
{
    $state = (string) ($c['schedule_state'] ?? '');
    return in_array($state, ['active', 'upcoming', 'ended'], true) ? $state : 'active';
}

function sale_detail_state_label(string $state): string
{
    return ['active' => '開催中', 'upcoming' => '開催予定', 'ended' => '終了'][$state] ?? '';
}

/**
 * 期間の文（「2026年12月4日(金) 20:00 〜 12月11日(金) 1:59」の形）。
 */
function sale_detail_period_text(array $c): string
{
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $e = sale_detail_dt((string) ($c['ends_at'] ?? ''));
    $start = sale_detail_format_full($s, sale_time_is_known($c, 'starts_time_known'));
    if (sale_campaign_end_is_estimated($c) || !$e) {
        return $start . ' から（終了日は未定）';
    }
    $end = sale_detail_format_full($e, sale_time_is_known($c, 'ends_time_known'));
    return $start . ' 〜 ' . $end;
}

/**
 * H1 直下の回答文。
 *
 * @return array{headline: string, detail: string}
 */
function sale_detail_answer(array $c): array
{
    $store = (string) ($c['store_name'] ?? '');
    $title = (string) ($c['title'] ?? '');
    $name = ($store !== '' ? $store . 'の' : '') . '「' . $title . '」';
    $state = sale_detail_state($c);
    $period = sale_detail_period_text($c);
    $tz = new DateTimeZone('Asia/Tokyo');
    $today = (new DateTimeImmutable('now', $tz))->setTime(0, 0);
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $e = sale_detail_dt((string) ($c['ends_at'] ?? ''));

    if ($state === 'upcoming') {
        $days = $s ? (int) $today->diff($s->setTime(0, 0))->format('%r%a') : null;
        $when = $days === null ? '' : ($days <= 0 ? '本日から始まります。' : "あと{$days}日で始まります。");
        return ['headline' => $name . 'は開催予定です。', 'detail' => '開催期間は ' . $period . '。' . $when];
    }
    if ($state === 'ended') {
        return [
            'headline' => $name . 'は終了しました。',
            'detail' => '開催期間は ' . $period . '。次回の開催は、決まり次第このサイトでお知らせします。',
        ];
    }
    $left = '';
    if ($e && !sale_campaign_end_is_estimated($c)) {
        $days = (int) $today->diff($e->setTime(0, 0))->format('%r%a');
        $left = $days <= 0 ? '本日が最終日です。' : "終了まであと{$days}日です。";
    }
    return ['headline' => $name . 'は現在開催中です。', 'detail' => '開催期間は ' . $period . '。' . $left];
}

/** 検索結果用の短い要約（title / description に使う） */
function sale_detail_answer_plain(array $c): string
{
    $a = sale_detail_answer($c);
    return $a['headline'] . $a['detail'];
}

/**
 * FAQ: 日程の自動生成分 + 承認済みの追加分。
 *
 * @return array<int, array{q: string, a: string}>
 */
function sale_detail_faq_items(array $c): array
{
    $title = (string) ($c['title'] ?? '');
    $period = sale_detail_period_text($c);
    $items = [['q' => $title . 'はいつからいつまでですか？', 'a' => $period . 'です。']];

    // 「前回はいつ開催されましたか？」は自動で作らない（過去の日付が誤っていることがあったため）

    $extra = $c['faq'] ?? [];
    if (is_array($extra)) {
        foreach ($extra as $row) {
            $q = is_array($row) ? trim((string) ($row['q'] ?? '')) : '';
            $a = is_array($row) ? trim((string) ($row['a'] ?? '')) : '';
            if ($q !== '' && $a !== '') {
                $items[] = ['q' => $q, 'a' => $a];
            }
        }
    }
    return $items;
}

// ---------------------------------------------------------------------------
// シリーズ（同じストアの同名セール）。タイトルから年・数字を除いて一致を見る。
// ---------------------------------------------------------------------------

/** 判定キーのうち、店舗を除いた部分（DB の series_forecasts.series_key と同じ）。 */
function sale_detail_series_text_key(array $c): string
{
    $parts = explode('|', sale_detail_series_key($c), 2);
    return $parts[1] ?? '';
}

/** 管理画面で承認された、このセールのシリーズの「過去の開催時期・次回の開催予想」。無ければ null。 */
function sale_detail_forecast(array $c): ?array
{
    static $cache = [];
    $id = (string) ($c['id'] ?? '');
    if ($id !== '' && array_key_exists($id, $cache)) {
        return $cache[$id];
    }
    $found = null;
    $key = sale_detail_series_text_key($c);
    if ($key !== '' && function_exists('sale_fetch_series_forecasts')) {
        foreach (sale_fetch_series_forecasts((string) ($c['store_id'] ?? '')) as $row) {
            if ((string) ($row['series_key'] ?? '') === $key) {
                $found = $row;
                break;
            }
        }
    }
    if ($id !== '') {
        $cache[$id] = $found;
    }
    return $found;
}

/**
 * AI が調べた過去の開催（このセール自身の年より前のもの）。出典付きのものだけ。新しい順。
 *
 * @return array<int, array{year: int, start: string, end: string}>
 */
function sale_detail_forecast_editions(array $c): array
{
    $f = sale_detail_forecast($c);
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    if (!$f || !$s || !is_array($f['editions'] ?? null)) {
        return [];
    }
    $out = [];
    foreach ($f['editions'] as $e) {
        $src = (string) ($e['source_url'] ?? '');
        // 今回より前の開催だけ（年に複数回のセールは、同じ年の前の回も入る）
        if (strpos($src, 'http') !== 0 || (string) ($e['start'] ?? '') >= $s->format('Y-m-d')) {
            continue;
        }
        $out[] = ['year' => (int) $e['year'], 'start' => (string) $e['start'], 'end' => (string) $e['end']];
    }
    usort($out, static fn ($a, $b) => strcmp($b['start'], $a['start']));
    return $out;
}

/** 「2025年11月24日(月)〜12月1日(月)」形式（YYYY-MM-DD の文字列から）。 */
function sale_detail_range_label(string $start, string $end): string
{
    try {
        $s = new DateTimeImmutable($start);
        $e = new DateTimeImmutable($end);
    } catch (Exception $ex) {
        return '';
    }
    $w = ['日', '月', '火', '水', '木', '金', '土'];
    $text = $s->format('Y年n月j日') . '(' . $w[(int) $s->format('w')] . ')〜';
    if ($e->format('Y') !== $s->format('Y')) {
        $text .= $e->format('Y年');
    }
    return $text . $e->format('n月j日') . '(' . $w[(int) $e->format('w')] . ')';
}

/** 一致判定用キー。「ブラックフライデー 2026」と「ブラックフライデー 2025」が同じになる。 */
function sale_detail_series_key(array $c): string
{
    $title = (string) ($c['title'] ?? '');
    $t = function_exists('mb_convert_kana') ? mb_convert_kana($title, 'asKV', 'UTF-8') : $title;
    $t = mb_strtolower($t, 'UTF-8');
    $t = preg_replace('/[0-9]+/u', '', $t) ?? $t;
    $t = preg_replace('/第回|年度|[年月日]|vol\.?|no\.?/iu', '', $t) ?? $t;
    $t = preg_replace('/[\p{P}\p{S}\p{Z}\p{Cf}\s]+/u', '', $t) ?? $t;
    if ($t === '') {
        $t = $title;
    }
    return (string) ($c['store_slug'] ?? '') . '|' . $t;
}

/** 表示用のシリーズ名（西暦の年だけ除く）。例: ブラックフライデー */
function sale_detail_series_name(array $c): string
{
    $title = (string) ($c['title'] ?? '');
    $name = trim((string) preg_replace('/\s*(?:19|20)\d{2}\s*年?\s*/u', ' ', $title));
    return $name !== '' ? $name : $title;
}

function sale_detail_ts(array $c, string $key = 'starts_at'): int
{
    $dt = sale_detail_dt((string) ($c[$key] ?? ''));
    return $dt ? $dt->getTimestamp() : 0;
}

/**
 * 同じシリーズの他の開催。
 *
 * @return array{past: array<int, array<string, mixed>>, next: ?array<string, mixed>, latest: bool, editions: array<int, array<string, mixed>>}
 *   past: 終了済み（新しい順） / next: 開催中を優先、なければ直近の開催予定 / latest: 自分より後の開催が無い
 */
function sale_detail_series(array $c): array
{
    static $cache = [];
    $id = (string) ($c['id'] ?? '');
    if ($id !== '' && isset($cache[$id])) {
        return $cache[$id];
    }
    $out = ['past' => [], 'next' => null, 'latest' => true, 'editions' => [$c]];
    $store_slug = (string) ($c['store_slug'] ?? '');
    if ($store_slug === '' || !function_exists('sale_fetch_campaigns')) {
        return $out;
    }
    $all = sale_fetch_campaigns(null, $store_slug);
    if (is_wp_error($all) || !is_array($all)) {
        return $out;
    }
    $key = sale_detail_series_key($c);
    $mine = sale_detail_ts($c);
    $ended = [];
    $active = [];
    $upcoming = [];
    foreach (sale_filter_public_campaigns($all) as $row) {
        if ((string) ($row['id'] ?? '') === $id || sale_detail_series_key($row) !== $key) {
            continue;
        }
        $out['editions'][] = $row;
        if (sale_detail_ts($row) > $mine) {
            $out['latest'] = false;
        }
        $state = sale_detail_state($row);
        if ($state === 'ended') {
            $ended[] = $row;
        } elseif ($state === 'active') {
            $active[] = $row;
        } else {
            $upcoming[] = $row;
        }
    }
    usort($ended, static fn ($a, $b) => sale_detail_ts($b) <=> sale_detail_ts($a));
    usort($active, static fn ($a, $b) => sale_detail_ts($a) <=> sale_detail_ts($b));
    usort($upcoming, static fn ($a, $b) => sale_detail_ts($a) <=> sale_detail_ts($b));
    $out['past'] = $ended;
    $out['next'] = $active[0] ?? ($upcoming[0] ?? null);
    if ($id !== '') {
        $cache[$id] = $out;
    }
    return $out;
}

/** 「2025年11月28日〜12月5日」形式（過去の開催の表示用）。 */
function sale_detail_edition_label(array $c): string
{
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $e = sale_detail_dt((string) ($c['ends_at'] ?? ''));
    if (!$s) {
        return '';
    }
    $text = $s->format('Y年n月j日');
    if ($e && !sale_campaign_end_is_estimated($c)) {
        $text .= '〜' . ($e->format('Y') !== $s->format('Y') ? $e->format('Y年') : '') . $e->format('n月j日');
    } else {
        $text .= '〜';
    }
    return $text;
}

function sale_detail_zone(int $day): string
{
    return $day <= 10 ? '上旬' : ($day <= 20 ? '中旬' : '下旬');
}

/**
 * 終了したセールの「次回の開催予想」。最新の開催（自分より後が無い）のときだけ返す。
 *
 * @return array{text: string, note: string}|null
 */
function sale_detail_prediction(array $c): ?array
{
    if (sale_detail_state($c) !== 'ended') {
        return null;
    }
    $series = sale_detail_series($c);
    if (!$series['latest']) {
        return null;
    }
    $done = array_values(array_filter($series['editions'], static fn ($x) => sale_detail_state($x) === 'ended' && sale_detail_dt((string) ($x['starts_at'] ?? ''))));
    if (!$done) {
        return null;
    }
    // 管理画面で承認された AI の予想があれば、それを使う（予想した年が過ぎていたら使わない）
    $f = sale_detail_forecast($c);
    if ($f && trim((string) ($f['forecast_text'] ?? '')) !== ''
        && (int) ($f['target_year'] ?? 0) >= (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format('Y')) {
        return [
            'text' => trim((string) $f['forecast_text']),
            'short' => trim((string) ($f['forecast_short'] ?? '')),
            'note' => '',
        ];
    }
    // 傾向が言えるのは、同名の開催が2回以上あるときだけ（1回だけだと、このページ自身の期間を繰り返すだけになる）
    if (count($done) < 2) {
        return null;
    }
    usort($done, static fn ($a, $b) => sale_detail_ts($b) <=> sale_detail_ts($a));
    $done = array_slice($done, 0, 3);

    $parts = [];
    $months = [];
    $zones = [];
    foreach ($done as $x) {
        $s = sale_detail_dt((string) $x['starts_at']);
        $parts[] = sale_detail_edition_label($x);
        $months[$s->format('n')] = true;
        $zones[sale_detail_zone((int) $s->format('j'))] = true;
    }
    $tail = '次回の開催は、決まり次第このサイトでお知らせします。';
    $text = implode('、', $parts) . 'に開催されました。';
    if (count($months) === 1) {
        $m = (string) array_key_first($months);
        $zone = count($zones) === 1 ? (string) array_key_first($zones) : '';
        $text .= '例年' . $m . '月' . $zone . 'に開催されており、次回も同じ時期になる可能性があります。';
    } else {
        $text .= '開催時期は年によって異なります。';
    }
    $text .= $tail;
    return ['text' => $text, 'note' => '※過去の実績からの予想です。公式の発表ではありません。'];
}

/** 開催予定の「開始まで◯日」吹き出し。 */
function sale_start_bubble(array $c): ?array
{
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    if (!$s) {
        return null;
    }
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->setTime(0, 0);
    $days = (int) $today->diff($s->setTime(0, 0))->format('%r%a');
    if ($days <= 0) {
        return ['tone' => 'note', 'line1' => '本日', 'line2' => '開始'];
    }
    return ['tone' => $days <= 2 ? 'accent' : 'soft', 'line1' => '開始まで', 'line2' => $days . '日'];
}

/**
 * 開催予定カードの「開催まであと◯日／◯時間」。24時間を切ったら時間（開始時刻が分かるときだけ）、それ以外は日数。
 */
function sale_start_countdown(array $c): string
{
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    if (!$s) {
        return '';
    }
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
    $secs = $s->getTimestamp() - $now->getTimestamp();
    if ($secs > 0 && $secs < 86400 && sale_time_is_known($c, 'starts_time_known')) {
        return '開催まであと' . max(1, (int) ceil($secs / 3600)) . '時間';
    }
    $days = (int) $now->setTime(0, 0)->diff($s->setTime(0, 0))->format('%r%a');
    return $days <= 0 ? '本日開催' : '開催まであと' . $days . '日';
}

/** H1 直下の回答ブロック */
function sale_render_sale_answer(array $c): void
{
    $a = sale_detail_answer($c);
    $state = sale_detail_state($c);
    ?>
<div class="sale-cal__answer sale-cal__answer--<?php echo esc_attr($state); ?>">
  <p class="sale-cal__answer-head"><?php echo esc_html($a['headline']); ?></p>
  <p class="sale-cal__answer-body"><?php echo esc_html($a['detail']); ?></p>
</div>
    <?php
}

/** 「例年11月下旬」の形。終了済みの開催が2回以上あり、時期がそろっているときだけ返す。 */
function sale_detail_usual_timing(array $c): string
{
    $months = [];
    $zones = [];
    $n = 0;
    foreach (sale_detail_series($c)['editions'] as $x) {
        $s = sale_detail_dt((string) ($x['starts_at'] ?? ''));
        if (!$s || sale_detail_state($x) !== 'ended') {
            continue;
        }
        ++$n;
        $months[$s->format('n')] = true;
        $zones[sale_detail_zone((int) $s->format('j'))] = true;
    }
    if ($n < 2 || count($months) !== 1) {
        return '';
    }
    return '例年' . array_key_first($months) . '月' . (count($zones) === 1 ? array_key_first($zones) : '');
}

/**
 * カード直下の導入文。開催中 / 開催予定 / 終了の状態ごとに文面が変わる固定文。
 * <strong>（マーカー）と <b>（太字）だけを通す。日程や実績は書かない（それは下の基本情報・FAQ・履歴の役割）。
 */
function sale_render_sale_intro(array $c): void
{
    $store = (string) ($c['store_name'] ?? '');
    $title = (string) ($c['title'] ?? '');
    $state = sale_detail_state($c);
    $store_label = $store !== '' ? $store : 'このストア';

    $has_pred = sale_detail_prediction($c) !== null;
    // 導入文は状態別の固定文。<strong>（マーカー）と <b>（太字）だけを通す。店名・セール名は必ずエスケープして埋め込む。
    $e_name = ($store !== '' ? esc_html($store) . 'の' : '') . '「' . esc_html($title) . '」';
    $e_title = '「' . esc_html($title) . '」';
    $e_store = esc_html($store_label);
    if ($state === 'ended') {
        $paras = [
            $e_name . 'は、今回の<strong>開催期間を終了</strong>しました。',
            'このページでは、<b>' . $e_title . 'の過去の開催期間やセール内容を記録しています。</b>次回の開催時期を考える際の参考として、過去の開催履歴やよくある質問も確認できます。',
            'また、' . $e_store . 'で現在開催中のセール・キャンペーンも一覧で確認できますので、是非最後までご覧ください。',
        ];
        $points = array_values(array_filter([
            'セールの基本情報、内容',
            $has_pred ? '次回の開催予想' : '',
            'よくある質問',
            '過去のセール履歴',
            $store_label . 'で開催中または開催予定のセール情報',
        ]));
    } elseif ($state === 'upcoming') {
        $paras = [
            $e_name . 'が、まもなく始まります！',
            'このページでは、<b>' . $e_title . 'の開催期間やセールの内容、利用条件など、事前に知っておきたい情報をまとめています。</b>過去の開催履歴も掲載しているので、今回の開催内容との比較にもご利用いただけます。',
            'また、' . $e_store . 'で現在開催中のほかのセール・キャンペーンも一覧で確認できますので、是非最後までご覧ください。',
        ];
    } else {
        $paras = [
            $e_name . 'は、<strong>現在開催中</strong>です！',
            'このページでは、<b>' . $e_title . 'の開催期間や内容、利用条件などの基本情報をまとめています。</b>よくある質問や過去の開催履歴も確認できるので、買い物のタイミングを決める際にお役立てください。',
            'また、' . $e_store . 'で現在開催中のほかのセール・キャンペーンも一覧で確認できますので、是非最後までご覧ください。',
        ];
    }
    if ($state === 'active' || $state === 'upcoming') {
        $points = [
            'セールの開催期間、基本情報',
            'セールの内容',
            'よくある質問',
            '過去のセール履歴',
            $store_label . 'で開催中または開催予定のセール情報',
        ];
    }
    ?>
<div class="sale-cal__sale-intro">
  <?php foreach ($paras as $para) : ?>
    <p><?php echo wp_kses($para, ['strong' => [], 'b' => []]); ?></p>
  <?php endforeach; ?>
  <div class="sale-cal__sale-points">
    <p class="sale-cal__sale-points-title">このページでわかること</p>
    <ul>
      <?php foreach ($points as $point) : ?>
        <li><?php echo esc_html($point); ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
    <?php
}

/**
 * 終了後の「公式サイトを見る」ボタンのリンク先（公式トップ）。
 * ストアのアフィリエイトURL（あれば）→ 公式URL。セール個別のURL（終了済みのページ）は使わない。
 */
function sale_detail_ended_official_url(array $c, ?array $store): string
{
    if (sale_detail_state($c) !== 'ended' || !is_array($store)) {
        return '';
    }
    $url = sale_http_url((string) ($store['affiliate_url'] ?? ''));
    return $url !== '' ? $url : sale_http_url((string) ($store['official_url'] ?? ''));
}

/** 基本情報（表）＋概要（H3）＋公式リンク。終了後は「公式サイトを見る」（公式トップ。アフィリエイトURL優先）。 */
function sale_render_sale_basic(array $c, ?array $store): void
{
    $title = (string) ($c['title'] ?? '');
    $state = sale_detail_state($c);
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $e = sale_detail_dt((string) ($c['ends_at'] ?? ''));
    $start = sale_detail_format_full($s, sale_time_is_known($c, 'starts_time_known'));
    $end = (sale_campaign_end_is_estimated($c) || !$e)
        ? '未定'
        : sale_detail_format_full($e, sale_time_is_known($c, 'ends_time_known'));
    $store_name = (string) ($c['store_name'] ?? '');
    // ショップ名のリンクは、サイト内のショップ詳細ページ（内部リンク）
    $store_slug = (string) ($c['store_slug'] ?? '');
    $store_page = $store_slug !== '' ? home_url('/shops/' . rawurlencode($store_slug) . '/') : '';
    $href = '';
    if ($state !== 'ended') {
        $href = sale_campaign_outbound_url($c, $store);
        if (($href === '' || $href === '#') && is_array($store)) {
            $href = sale_outbound_url($store);
        }
        if ($href === '#') {
            $href = '';
        }
    }
    // 終了後は、ボタンを「公式サイトを見る」にして公式トップへ送る。
    $ended_href = sale_detail_ended_official_url($c, $store);
    $desc = trim((string) ($c['description'] ?? ''));
    // 開催予定は、紹介文が空でも「概要」を出す（概要（summary）があればそれを本文にする）
    if ($desc === '' && $state === 'upcoming') {
        $desc = trim((string) ($c['summary'] ?? ''));
    }
    // 概要文の末尾の定型文（開催中・開催予定のみ）。「公式ページ」は、下のボタンと同じ遷移先（特設ページ → なければ公式サイト）。
    $special_note = '';
    if ($state !== 'ended' && $href !== '') {
        $special_note = '<br><br>' . esc_html($title) . 'について詳しくは、こちらの'
            . '<a class="sale-cal__text-link" href="' . esc_url($href) . '"' . sale_outbound_attrs($href, is_array($store) ? $store : null, $c) . '>' . esc_html($store_name) . '公式ページ</a>'
            . 'をご確認ください。';
    }
    // 情報源の確認日: H1 下の「更新日」と同じ値（sale_ops_updated_iso）。ページ内で日付が食い違わないようにする。
    $confirmed = sale_detail_dt((string) sale_ops_updated_iso(is_array($store) ? $store : null, [$c]));
    $source_label = $confirmed ? '公式サイト（' . $confirmed->format('Y.m.d') . ' 確認）' : '公式サイト';
    // 見出しに開始年月を添える（古くなっても、いつのセールか分かるように）。セール名に同じ年月があれば付けない。
    $start_dt = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $basic_ym = $start_dt ? $start_dt->format('Y年n月') : '';
    $basic_head = ($basic_ym !== '' && mb_strpos($title, $basic_ym) === false) ? $title . '[' . $basic_ym . ']' : $title;
    ?>
<section class="sale-cal__sub-section sale-cal__sale-basic">
  <?php sale_render_sub_heading($basic_head . 'の基本情報'); ?>
  <table class="sale-cal__facts">
    <tbody>
      <tr><th scope="row">開催日時</th><td><?php echo esc_html($start); ?></td></tr>
      <tr><th scope="row">終了日時</th><td><?php echo esc_html($end); ?></td></tr>
      <tr><th scope="row">開催状況</th><td><?php echo esc_html(sale_detail_state_label($state)); ?></td></tr>
      <?php if ($store_name !== '') : ?>
        <tr><th scope="row">ショップ</th><td>
          <?php if ($store_page !== '') : ?>
            <a class="sale-cal__text-link" href="<?php echo esc_url($store_page); ?>"><?php echo esc_html($store_name); ?></a>
          <?php else : ?>
            <?php echo esc_html($store_name); ?>
          <?php endif; ?>
        </td></tr>
      <?php endif; ?>
      <tr><th scope="row">情報源</th><td><?php echo esc_html($source_label); ?></td></tr>
    </tbody>
  </table>
  <?php if ($state !== 'ended') : ?>
    <p class="sale-cal__sub-note">※期間・条件は変更される場合があります。最新情報は公式サイトでご確認ください。</p>
  <?php endif; ?>
  <?php if ($ended_href !== '') {
      sale_render_more_cta(['url' => $ended_href, 'label' => '公式サイトを見る', 'external' => true, 'store' => is_array($store) ? $store : null, 'campaign' => $c, 'class' => 'sale-cal__sale-basic-cta']);
  } elseif ($href !== '') {
      sale_render_more_cta(['url' => $href, 'label' => '公式サイトのセール情報はこちら', 'external' => true, 'store' => is_array($store) ? $store : null, 'campaign' => $c, 'class' => 'sale-cal__sale-basic-cta']);
  } ?>
  <?php if ($desc !== '') : ?>
    <h3 class="sale-cal__sale-h3"><?php echo esc_html($title); ?>の概要</h3>
    <div class="sale-cal__about-text"><?php echo sale_format_summary($desc); ?><?php echo $special_note; // 組み立て時にエスケープ済み ?></div>
  <?php endif; ?>
</section>
    <?php
}

/** 文章中の <strong> と <b> だけを通す。ほかのタグは取り除く。 */
function sale_detail_bold(string $text): string
{
    return wp_kses($text, ['strong' => [], 'b' => []]);
}

/** 終了後だけ出す「次回の開催予想」。 */
function sale_render_sale_prediction(array $c, ?array $store = null): void
{
    $pred = sale_detail_prediction($c);
    if (!$pred) {
        return;
    }
    ?>
<section class="sale-cal__sub-section sale-cal__sale-prediction">
  <?php sale_render_sub_heading(sale_detail_series_name($c) . 'の次回の開催予想'); ?>
  <?php foreach (preg_split('/\n\s*\n/', $pred['text']) ?: [] as $para) : ?>
    <p class="sale-cal__about-text sale-cal__forecast-text"><?php echo sale_detail_bold(trim($para)); ?></p>
  <?php endforeach; ?>
  <?php if (($pred['note'] ?? '') !== '') : ?>
    <p class="sale-cal__sub-note"><?php echo esc_html($pred['note']); ?></p>
  <?php endif; ?>
  <?php $ended_href = sale_detail_ended_official_url($c, $store);
  if ($ended_href !== '') {
      sale_render_more_cta(['url' => $ended_href, 'label' => '公式サイトを見る', 'external' => true, 'store' => $store, 'campaign' => $c, 'class' => 'sale-cal__sale-basic-cta']);
  } ?>
</section>
    <?php
}

/** FAQ（日程の自動生成分 + 承認済みの追加分）。 */
function sale_render_sale_faq(array $c, ?array $store = null): void
{
    // 注意書きの「公式サイト」のリンク先。終了後は公式サイトで固定、開催中・開催予定はセールのページ（なければ公式サイト）。
    $official = '';
    if (is_array($store)) {
        $top = sale_outbound_url($store);
        $official = $top === '#' ? '' : $top;
    }
    $faq_store_name = (string) ($c['store_name'] ?? '');
    $link = $official;
    if (sale_detail_state($c) !== 'ended') {
        $link = sale_campaign_outbound_url($c, $store);
        if ($link === '' || $link === '#') {
            $link = $official;
        }
    }
    ?>
<section class="sale-cal__sub-section sale-cal__sale-faq">
  <?php sale_render_sub_heading((string) ($c['title'] ?? '') . 'のFAQ'); ?>
  <dl class="sale-cal__faq">
    <?php foreach (sale_detail_faq_items($c) as $item) : ?>
      <div class="sale-cal__faq-item">
        <dt><span class="sale-cal__faq-mark" aria-hidden="true">Q</span><span class="sale-cal__faq-text"><?php echo esc_html($item['q']); ?></span></dt>
        <dd><span class="sale-cal__faq-mark sale-cal__faq-mark--a" aria-hidden="true">A</span><span class="sale-cal__faq-text"><?php echo esc_html($item['a']); ?></span></dd>
      </div>
    <?php endforeach; ?>
  </dl>
  <p class="sale-cal__sub-note">※掲載情報は変更される場合があります。ご利用前に<?php if ($link !== '') : ?><a class="sale-cal__text-link" href="<?php echo esc_url($link); ?>"<?php echo sale_outbound_attrs($link, is_array($store) ? $store : null, $c); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html($faq_store_name); ?>公式サイト</a><?php else : ?><?php echo esc_html($faq_store_name); ?>公式サイト<?php endif; ?>で最新情報をご確認ください。</p>
</section>
    <?php
}

/** 構造化データ（Event / FAQPage） */
function sale_render_sale_jsonld(array $c, ?array $store): void
{
    $url = sale_current_request_url();
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $e = sale_detail_dt((string) ($c['ends_at'] ?? ''));
    $desc = trim((string) ($c['description'] ?? ''));
    $event = [
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => (string) ($c['store_name'] ?? '') . ' ' . (string) ($c['title'] ?? ''),
        'url' => $url,
        'description' => $desc !== '' ? wp_strip_all_tags($desc) : sale_detail_answer_plain($c),
        'eventStatus' => 'https://schema.org/EventScheduled',
        'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
        'location' => ['@type' => 'VirtualLocation', 'url' => $url],
        'organizer' => ['@type' => 'Organization', 'name' => (string) ($c['store_name'] ?? '')],
    ];
    if ($s) {
        $event['startDate'] = $s->format('c');
    }
    if ($e && !sale_campaign_end_is_estimated($c)) {
        $event['endDate'] = $e->format('c');
    }
    $faq = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(static fn ($i) => [
            '@type' => 'Question',
            'name' => $i['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']],
        ], sale_detail_faq_items($c)),
    ];
    foreach ([$event, $faq] as $ld) {
        echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
}

/**
 * H1 用の前半（[ショップ名]「[年月] [セール名]」）。<title> は sale_detail_page_title（別の定型）。
 * [年月] は開始日（JST）の「2026年12月」。セール名にすでに同じ年月が入っていれば付けない。
 */
function sale_detail_title_core(array $c): string
{
    $store = (string) ($c['store_name'] ?? '');
    $title = (string) ($c['title'] ?? '');
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $ym = $s ? $s->format('Y年n月') : '';
    $head = ($ym !== '' && mb_strpos($title, $ym) === false) ? $ym . ' ' . $title : $title;
    return $store . '「' . $head . '」';
}

function sale_detail_page_title(array $c): string
{
    // 状態ごとの定型（末尾の「– DEAR SALE.」は document_title_parts 側で付く）
    //   開催中:   【開催中】[ショップ]「[セール名]」はいつまで？期間・詳細まとめ
    //   開催予定: 【[開始月/日]開始】[ショップ]「[セール名]」はいつから？開催期間・詳細
    //   終了:     【終了】[ショップ]「[セール名]」の開催期間・詳細（[開始年]年[開始月]月実績）
    $store = (string) ($c['store_name'] ?? '');
    $name = (string) ($c['title'] ?? '');
    $core = $store . '「' . $name . '」';
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $state = sale_detail_state($c);
    if ($state === 'active') {
        return '【開催中】' . $core . 'はいつまで？期間・詳細まとめ';
    }
    if ($state === 'upcoming') {
        $md = $s ? '【' . $s->format('n/j') . '開始】' : '';
        return $md . $core . 'はいつから？開催期間・詳細';
    }
    $ym = $s ? '（' . $s->format('Y年n月') . '実績）' : '';
    return '【終了】' . $core . 'の開催期間・詳細' . $ym;
}

/**
 * セール詳細の meta description（状態で3パターン）。日付は「12月15日」の形（年が違うときだけ年も付ける）。
 * 終了日が未定・推定のときは終了日の部分を省く。
 */
function sale_detail_meta_description(array $c): string
{
    $store = (string) ($c['store_name'] ?? '');
    $name = (string) ($c['title'] ?? '');
    $s = sale_detail_dt((string) ($c['starts_at'] ?? ''));
    $e = (!sale_campaign_end_is_estimated($c)) ? sale_detail_dt((string) ($c['ends_at'] ?? '')) : null;
    $thisYear = wp_date('Y');
    $fmt = static function (?DateTimeImmutable $d) use ($thisYear): string {
        if (!$d) {
            return '';
        }
        return $d->format('Y') === $thisYear ? $d->format('n月j日') : $d->format('Y年n月j日');
    };
    $sd = $fmt($s);
    $ed = $fmt($e);
    $state = sale_detail_state($c);
    if ($state === 'active') {
        $until = $ed !== '' ? '（〜' . $ed . 'まで）' : '';
        return $store . 'で現在開催中の「' . $name . '」' . $until . 'のキャンペーン詳細です。終了日時や対象条件、公式ページへのリンクをまとめてチェックできます。';
    }
    if ($state === 'upcoming') {
        $from = $sd !== '' ? $sd . 'から' : '';
        $until = $ed !== '' ? '（〜' . $ed . 'まで）' : '';
        return $store . 'で' . $from . '開催予定の「' . $name . '」' . $until . 'の事前情報まとめです。開始日時やキャンペーン詳細を事前にチェックして買い逃しを防げます。';
    }
    $range = $sd !== '' ? ($ed !== '' ? $sd . '〜' . $ed : $sd) . 'に' : '';
    return $store . 'で' . $range . '開催された「' . $name . '」の過去実績データです。過去の開催時期の目安や、現在開催中・次回予定の最新セール一覧も確認できます。';
}

/**
 * ページの H1（画面の見出し）。<title> とは別文言。
 *   開催中:   [ショップ名]「[年月] [セール名]」開催中！いつまで？内容・条件を徹底解説
 *   開催予定: [ショップ名]「[年月] [セール名]」はいつから？開催期間・内容を徹底解説
 *   終了（次回の開催予想あり）: [ショップ名]「[セール名]」の開催内容・次回の開催予想（年月は付けない）
 *   終了（予想なし）:           [ショップ名]「[年月] [セール名]」の開催期間・内容・過去の実績を総まとめ
 */
function sale_detail_h1_title(array $c): string
{
    $state = sale_detail_state($c);
    if ($state === 'ended' && sale_detail_prediction($c)) {
        return (string) ($c['store_name'] ?? '') . '「' . (string) ($c['title'] ?? '') . '」の開催内容・次回の開催予想';
    }
    $tail = [
        'active' => '開催中！いつまで？内容・条件を徹底解説',
        'upcoming' => 'はいつから？開催期間・内容を徹底解説',
        'ended' => 'の開催期間・内容・過去の実績を総まとめ',
    ][$state] ?? 'はいつ？開催期間・内容を徹底解説';
    return sale_detail_title_core($c) . $tail;
}

/** <title> 用（JSON-LD の WebPage name も同じ）。 */
function sale_detail_document_title(array $c): string
{
    return sale_detail_page_title($c);
}
