#!/bin/zsh
# 公開用リポジトリ（dearsale-maintenance）へ、ビルド元（static-site と子テーマ）を同期する。
# 使い方: ./sync-to-public.sh /path/to/dearsale-maintenance   （そのあと commit & push。push すると自動でビルド・公開される）
set -e
dest="${1:?公開用リポジトリのパス}"
root="$(cd "$(dirname "$0")/.." && pwd)"
mkdir -p "$dest/static-site" "$dest/wordpress/themes/swell_child" "$dest/.github/workflows"
rsync -a --delete --exclude dist --exclude workflow --exclude .DS_Store "$root/static-site/" "$dest/static-site/"
rsync -a --delete --exclude .DS_Store "$root/wordpress/themes/swell_child/" "$dest/wordpress/themes/swell_child/"
cp "$root/static-site/workflow/deploy.yml" "$dest/.github/workflows/deploy.yml"
