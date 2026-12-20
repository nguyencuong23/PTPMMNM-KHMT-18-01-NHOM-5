#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_PHP="$ROOT_DIR/app-php"

cd "$APP_PHP"

echo "[1/2] Nạp 2 sản phẩm và 10 hóa đơn demo..."
php artisan demo:seed-invoices

if [ "${1:-}" != "" ]; then
  echo "[2/2] Nhập danh mục UCI Online Retail cho tài khoản '$1'..."
  php artisan products:import-online-retail "$1"
else
  echo "[2/2] Bỏ qua nhập danh mục UCI (tùy chọn)."
  echo "      Để nhập thêm: tạo chủ cửa hàng bằng 'php artisan owner:create' trong app-php/,"
  echo "      rồi chạy: bash scripts/seed.sh <username-chu-cua-hang>"
fi

echo "Hoàn tất nạp dữ liệu."
