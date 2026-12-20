#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_PHP="$ROOT_DIR/app-php"
APP_PY="$ROOT_DIR/app-python"

for cmd in php composer python3; do
  if ! command -v "$cmd" >/dev/null 2>&1; then
    echo "Thiếu lệnh '$cmd'. Hãy cài môi trường theo mục 1 của README.md trước." >&2
    exit 1
  fi
done

echo "[1/4] Cài thư viện PHP..."
cd "$APP_PHP"
composer install --no-interaction --prefer-dist

echo "[2/4] Chuẩn bị file .env..."
if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -qE '^APP_KEY=base64:.+' .env; then
  php artisan key:generate --ansi
fi

if ! grep -qE '^RECOMMENDER_TOKEN=.+' .env; then
  TOKEN="$(python3 -c 'import secrets; print(secrets.token_hex(32))')"
  if grep -q '^RECOMMENDER_TOKEN=' .env; then
    sed -i "s|^RECOMMENDER_TOKEN=.*|RECOMMENDER_TOKEN=${TOKEN}|" .env
  else
    printf '\nRECOMMENDER_TOKEN=%s\n' "$TOKEN" >> .env
  fi
  echo "Đã tạo RECOMMENDER_TOKEN mới trong app-php/.env"
fi

if grep -q '^CACHE_STORE=database$' .env; then
  sed -i 's|^CACHE_STORE=database$|CACHE_STORE=file|' .env
fi

if grep -q '^DB_CONNECTION=sqlite$' .env; then
  mkdir -p database
  touch database/database.sqlite
fi

echo "[3/4] Cài thư viện Python..."
cd "$APP_PY"
if [ ! -d .venv ]; then
  python3 -m venv .venv
fi
.venv/bin/python -m pip install --upgrade pip
.venv/bin/python -m pip install -r requirements.txt

echo "[4/4] Chạy migration CSDL..."
cd "$APP_PHP"
php artisan migrate --force

echo "Hoàn tất cài đặt. Tiếp theo chạy: bash scripts/seed.sh"
