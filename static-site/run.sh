#!/bin/zsh
# 静的サイトを書き出す。使い方: ./run.sh [SITE_BASE] [出力先]
cd "$(dirname "$0")/.."
set -a; source web/.env.local 2>/dev/null; set +a
cd static-site
SB_URL="$NEXT_PUBLIC_SUPABASE_URL" SB_KEY="$NEXT_PUBLIC_SUPABASE_ANON_KEY" SITE_BASE="${1:-https://dearsale.com}" php build.php "${2:-$PWD/dist}"
