#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_PHP="$ROOT_DIR/app-php"
APP_PY="$ROOT_DIR/app-python"

echo "[1/3] Kiểm thử PHP (PHPUnit)..."
cd "$APP_PHP"
php artisan test

echo "[2/3] Kiểm thử Python (unittest)..."
cd "$APP_PY"
if [ -x .venv/bin/python ]; then
  .venv/bin/python -m unittest test_main.py
else
  python3 -m unittest test_main.py
fi

echo "[3/3] Kiểm thử JavaScript (node --test)..."
cd "$APP_PHP"
if command -v node >/dev/null 2>&1; then
  node --test tests/JavaScript/admin-products.test.mjs
else
  echo "Bỏ qua kiểm thử JS vì chưa cài Node.js."
fi

echo "Tất cả bộ kiểm thử đã chạy xong."
