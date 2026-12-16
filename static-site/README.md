# static-site（臨時の静的版 dearsale.com）

ConoHa 障害中の臨時対応。WordPress 子テーマ（`../wordpress/themes/swell_child`）の PHP をそのまま使い、
Supabase（anon key で読み取り）のデータから全ページを静的 HTML に書き出す。

- `./run.sh [SITE_BASE] [出力先]` … 例: `./run.sh https://dearsale.com /tmp/out`（PHP 必須、`web/.env.local` の anon key を使う）
- `shim.php` … WordPress 関数の最小代用品 / `header.php` `footer.php` … SWELL の代わり / `static-base.css` … SWELL 本体 CSS の代わり
- 出力先を公開リポジトリ（GitHub Pages）に push して公開する。
- 動かないもの: セール一覧・ショップ一覧の絞り込み/検索（GET フォーム）、お問い合わせフォーム、INFO 投稿（WP の DB にあった）。
