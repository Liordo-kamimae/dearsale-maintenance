<?php

if (!defined('ABSPATH')) {
    exit;
}

function sale_get_option(string $key, string $default = ''): string
{
    $value = get_option('sale_calendar_' . $key, $default);
    return is_string($value) ? trim($value) : $default;
}

function sale_supabase_url(): string
{
    if (defined('SALE_SUPABASE_URL') && SALE_SUPABASE_URL) {
        return rtrim((string) SALE_SUPABASE_URL, '/');
    }
    return rtrim(sale_get_option('supabase_url'), '/');
}

function sale_supabase_anon_key(): string
{
    if (defined('SALE_SUPABASE_ANON_KEY') && SALE_SUPABASE_ANON_KEY) {
        return (string) SALE_SUPABASE_ANON_KEY;
    }
    return sale_get_option('supabase_anon_key');
}

function sale_is_noindex(): bool
{
    if (defined('SALE_NOINDEX')) {
        return (bool) SALE_NOINDEX;
    }
    return sale_get_option('noindex', '1') === '1';
}

add_action('admin_menu', function () {
    add_options_page(
        'DEAR SALE設定',
        'DEAR SALE設定',
        'manage_options',
        'sale-calendar',
        'sale_render_settings_page'
    );
});

add_action('admin_init', function () {
    register_setting('sale_calendar', 'sale_calendar_supabase_url', [
        'type' => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default' => '',
    ]);
    register_setting('sale_calendar', 'sale_calendar_supabase_anon_key', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
    ]);
    register_setting('sale_calendar', 'sale_calendar_noindex', [
        'type' => 'string',
        'sanitize_callback' => static function ($value) {
            return $value === '1' ? '1' : '0';
        },
        'default' => '1',
    ]);
    register_setting('sale_calendar', 'sale_calendar_cache_purge_secret', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
    ]);
    register_setting('sale_calendar', 'sale_calendar_cache_ttl', [
        'type' => 'integer',
        'sanitize_callback' => static function ($value) {
            $n = (int) $value;
            return max(0, min(86400, $n));
        },
        'default' => 300,
    ]);

    $text_fields = [
        'contact_msg_sent' => '送信しました。内容を確認のうえ、必要に応じてご連絡します。',
        'contact_msg_invalid' => '入力内容を確認してください。',
        'contact_msg_error' => '送信に失敗しました。時間をおいて再度お試しください。',
        'contact_btn_label' => '送信する',
        'contact_notify_subject' => '[{brand}] お問い合わせ: {type}',
        'contact_notify_body' => "お問い合わせの種類: {type}\nメール: {email}\n\n{body}\n",
        'contact_autoreply_subject' => '【{brand}】お問い合わせを受け付けました',
        'contact_autoreply_body' => "このたびはお問い合わせありがとうございます。\n以下の内容で受け付けました。\n\nお問い合わせの種類: {type}\n---\n{body}\n---\n\n内容を確認のうえ、必要に応じてご連絡します。\n※このメールは自動送信です。\n\n{brand}\n{site_url}\n",
    ];
    foreach ($text_fields as $key => $default) {
        register_setting('sale_calendar', 'sale_calendar_' . $key, [
            'type' => 'string',
            'sanitize_callback' => static function ($value) {
                return is_string($value) ? sanitize_textarea_field($value) : '';
            },
            'default' => $default,
        ]);
    }
    register_setting('sale_calendar', 'sale_calendar_contact_autoreply', [
        'type' => 'string',
        'sanitize_callback' => static function ($value) {
            return $value === '1' ? '1' : '0';
        },
        'default' => '1',
    ]);
});

/**
 * お問い合わせ関連の設定値（未設定時はデフォルト）。
 */
function sale_contact_option(string $key, string $default = ''): string
{
    $defaults = [
        'contact_msg_sent' => '送信しました。内容を確認のうえ、必要に応じてご連絡します。',
        'contact_msg_invalid' => '入力内容を確認してください。',
        'contact_msg_error' => '送信に失敗しました。時間をおいて再度お試しください。',
        'contact_btn_label' => '送信する',
        'contact_autoreply' => '1',
        'contact_notify_subject' => '[{brand}] お問い合わせ: {type}',
        'contact_notify_body' => "お問い合わせの種類: {type}\nメール: {email}\n\n{body}\n",
        'contact_autoreply_subject' => '【{brand}】お問い合わせを受け付けました',
        'contact_autoreply_body' => "このたびはお問い合わせありがとうございます。\n以下の内容で受け付けました。\n\nお問い合わせの種類: {type}\n---\n{body}\n---\n\n内容を確認のうえ、必要に応じてご連絡します。\n※このメールは自動送信です。\n\n{brand}\n{site_url}\n",
    ];
    if ($default === '' && isset($defaults[$key])) {
        $default = $defaults[$key];
    }
    return sale_get_option($key, $default);
}

/**
 * @param array{brand?: string, type?: string, email?: string, body?: string, site_url?: string} $vars
 */
function sale_contact_template(string $template, array $vars): string
{
    $brand = $vars['brand'] ?? (function_exists('sale_brand_name') ? sale_brand_name() : 'セールカレンダー');
    $replace = [
        '{brand}' => $brand,
        '{type}' => (string) ($vars['type'] ?? ''),
        '{email}' => (string) ($vars['email'] ?? ''),
        '{body}' => (string) ($vars['body'] ?? ''),
        '{site_url}' => (string) ($vars['site_url'] ?? home_url('/')),
    ];
    return strtr($template, $replace);
}

function sale_render_settings_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <div class="wrap">
        <h1>DEAR SALE設定</h1>
        <p>公開表示用。Secret / service_role は絶対に入れないでください（anon / publishable のみ）。</p>
        <p>テーマ: SWELL 子テーマで動作中です。</p>
        <form method="post" action="options.php">
            <?php settings_fields('sale_calendar'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="sale_calendar_supabase_url">Supabase URL</label></th>
                    <td>
                        <input type="url" class="regular-text" id="sale_calendar_supabase_url"
                               name="sale_calendar_supabase_url"
                               value="<?php echo esc_attr(sale_get_option('supabase_url')); ?>"
                               placeholder="https://xxxx.supabase.co" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_supabase_anon_key">anon / publishable key</label></th>
                    <td>
                        <input type="text" class="large-text" id="sale_calendar_supabase_anon_key"
                               name="sale_calendar_supabase_anon_key"
                               value="<?php echo esc_attr(sale_get_option('supabase_anon_key')); ?>" />
                    </td>
                </tr>
                <tr>
                    <th scope="row">ステージング noindex</th>
                    <td>
                        <input type="hidden" name="sale_calendar_noindex" value="0" />
                        <label>
                            <input type="checkbox" name="sale_calendar_noindex" value="1"
                                <?php checked(sale_get_option('noindex', '1'), '1'); ?> />
                            検索エンジンに載せない（ステージング推奨）
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_cache_ttl">キャッシュ秒数</label></th>
                    <td>
                        <input type="number" min="0" max="86400" id="sale_calendar_cache_ttl"
                               name="sale_calendar_cache_ttl"
                               value="<?php echo esc_attr(sale_get_option('cache_ttl', '300')); ?>" />
                        <p class="description">0 でキャッシュなし。初期 300 秒。最大 86400 秒（1日）。管理画面で公開内容を変えると、このキャッシュはすぐ消えます。</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_cache_purge_secret">キャッシュ削除キー</label></th>
                    <td>
                        <input type="text" class="regular-text" id="sale_calendar_cache_purge_secret"
                               name="sale_calendar_cache_purge_secret" autocomplete="off"
                               value="<?php echo esc_attr(sale_get_option('cache_purge_secret')); ?>" />
                        <p class="description">管理画面と同じ文字列にしてください。空なら削除リクエストは受け付けません。</p>
                    </td>
                </tr>
            </table>

            <h2>お問い合わせ</h2>
            <p>ページ上部の案内文は「固定ページ → お問い合わせ」で編集。下はフォーム周りと自動返信です。</p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_msg_sent">送信完了メッセージ</label></th>
                    <td>
                        <input type="text" class="large-text" id="sale_calendar_contact_msg_sent"
                               name="sale_calendar_contact_msg_sent"
                               value="<?php echo esc_attr(sale_contact_option('contact_msg_sent')); ?>" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_msg_invalid">入力エラーメッセージ</label></th>
                    <td>
                        <input type="text" class="large-text" id="sale_calendar_contact_msg_invalid"
                               name="sale_calendar_contact_msg_invalid"
                               value="<?php echo esc_attr(sale_contact_option('contact_msg_invalid')); ?>" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_msg_error">送信失敗メッセージ</label></th>
                    <td>
                        <input type="text" class="large-text" id="sale_calendar_contact_msg_error"
                               name="sale_calendar_contact_msg_error"
                               value="<?php echo esc_attr(sale_contact_option('contact_msg_error')); ?>" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_btn_label">送信ボタン</label></th>
                    <td>
                        <input type="text" class="regular-text" id="sale_calendar_contact_btn_label"
                               name="sale_calendar_contact_btn_label"
                               value="<?php echo esc_attr(sale_contact_option('contact_btn_label')); ?>" />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_notify_subject">通知メールの件名</label></th>
                    <td>
                        <input type="text" class="large-text" id="sale_calendar_contact_notify_subject"
                               name="sale_calendar_contact_notify_subject"
                               value="<?php echo esc_attr(sale_contact_option('contact_notify_subject')); ?>" />
                        <p class="description">管理者（自分）に届くメール。使える置換: <code>{brand}</code> <code>{type}</code> <code>{email}</code> <code>{site_url}</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_notify_body">通知メールの本文</label></th>
                    <td>
                        <textarea class="large-text" rows="6" id="sale_calendar_contact_notify_body"
                                  name="sale_calendar_contact_notify_body"><?php echo esc_textarea(sale_contact_option('contact_notify_body')); ?></textarea>
                        <p class="description">使える置換: <code>{brand}</code> <code>{type}</code> <code>{email}</code> <code>{body}</code> <code>{site_url}</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">自動返信</th>
                    <td>
                        <input type="hidden" name="sale_calendar_contact_autoreply" value="0" />
                        <label>
                            <input type="checkbox" name="sale_calendar_contact_autoreply" value="1"
                                <?php checked(sale_contact_option('contact_autoreply', '1'), '1'); ?> />
                            問い合わせた方へ自動返信メールを送る
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_autoreply_subject">自動返信の件名</label></th>
                    <td>
                        <input type="text" class="large-text" id="sale_calendar_contact_autoreply_subject"
                               name="sale_calendar_contact_autoreply_subject"
                               value="<?php echo esc_attr(sale_contact_option('contact_autoreply_subject')); ?>" />
                        <p class="description">使える置換: <code>{brand}</code> <code>{type}</code> <code>{email}</code> <code>{site_url}</code></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="sale_calendar_contact_autoreply_body">自動返信の本文</label></th>
                    <td>
                        <textarea class="large-text" rows="10" id="sale_calendar_contact_autoreply_body"
                                  name="sale_calendar_contact_autoreply_body"><?php echo esc_textarea(sale_contact_option('contact_autoreply_body')); ?></textarea>
                        <p class="description">使える置換: <code>{brand}</code> <code>{type}</code> <code>{email}</code> <code>{body}</code> <code>{site_url}</code></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <hr />
        <h2>固定ページとショートコード</h2>
        <p>文章・構成は「固定ページ」で編集します。動的な一覧だけショートコードを本文に置いてください。</p>
        <ul>
            <li><code>[sale_store_count]</code> … 掲載店舗数</li>
            <li><code>[sale_category_chips base="home|calendar|shops"]</code> … カテゴリ絞り込み</li>
            <li><code>[sale_campaign_lists]</code> … 開催中／これから／終了間近</li>
            <li><code>[sale_featured_stores]</code> … 注目店舗グリッド</li>
            <li><code>[sale_stores_directory]</code> … 店舗一覧</li>
            <li><code>[sale_calendar]</code> … 月カレンダー</li>
            <li><code>[sale_contact_form]</code> … お問い合わせフォーム</li>
            <li><code>[sale_notes_index]</code> … ガイド子ページ一覧</li>
            <li><code>[sale_store_cta]</code> / <code>[sale_store_hub]</code> / <code>[sale_store_next]</code> / <code>[sale_store_schedule]</code> / <code>[sale_store_links]</code> … 店舗詳細の動的パーツ（親ページ「店舗から探す」の子にすると slug 自動）</li>
            <li><code>[sale_store_faq]</code> … 店舗ページ共通の「よくある質問」（文面は店舗テンプレートと同じ1か所で管理）</li>
        </ul>
        <p>店舗詳細は固定ページ化推奨（親: 店舗から探す、スラッグ=店舗slug）。未作成の店は従来どおり動的テンプレ。セール詳細（<code>/sales/スラッグ/</code>）はデータ駆動のままです。</p>
        <hr />
        <p>接続テスト:
            <?php
            $url = sale_supabase_url();
            $key = sale_supabase_anon_key();
            if (!$url || !$key) {
                echo '<strong style="color:#b32d2e;">未設定</strong>';
            } else {
                $stores = sale_fetch_stores();
                if (is_wp_error($stores)) {
                    echo '<strong style="color:#b32d2e;">失敗: ' . esc_html($stores->get_error_message()) . '</strong>';
                } else {
                    echo '<strong style="color:#007017;">OK（店舗 ' . count($stores) . ' 件）</strong>';
                }
            }
            ?>
        </p>
    </div>
    <?php
}
