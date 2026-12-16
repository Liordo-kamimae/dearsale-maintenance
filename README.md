# dearsale.com（臨時の静的版）

ConoHa 障害中の臨時公開。毎時、Supabase の公開データから全ページを書き出して GitHub Pages に公開します（`.github/workflows/deploy.yml`）。
ビルド元は `static-site/` と `wordpress/themes/swell_child/`（本体リポジトリから `static-site/sync-to-public.sh` で同期）。
