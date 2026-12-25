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
elif [ -t 0 ]; then
  echo "[2/2] Tài khoản chủ cửa hàng và danh mục UCI Online Retail (tùy chọn)"
  read -r -p "Bạn có muốn tạo chủ cửa hàng và nhập danh mục UCI ngay bây giờ? [y/N] " REPLY
  case "$REPLY" in
    [yY]|[yY][eE][sS])
      php artisan owner:create
      php artisan products:import-online-retail
      ;;
    *)
      echo "Đã bỏ qua. Có thể chạy sau: bash scripts/seed.sh <username-chu-cua-hang>"
      ;;
  esac
else
  echo "[2/2] Bỏ qua nhập danh mục UCI (không có terminal tương tác)."
fi

echo "Hoàn tất nạp dữ liệu."
