#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_PHP="$ROOT_DIR/app-php"
APP_PY="$ROOT_DIR/app-python"

HOST="${HOST:-127.0.0.1}"
PORT="${PORT:-8000}"
WITH_WORKER=0

if [ "${1:-}" = "--with-worker" ]; then
  WITH_WORKER=1
fi

if [ ! -f "$APP_PHP/.env" ]; then
  echo "Chưa có app-php/.env. Hãy chạy: bash scripts/install.sh" >&2
  exit 1
fi

if [ ! -x "$APP_PY/.venv/bin/python" ]; then
  echo "Chưa có app-python/.venv. Hãy chạy: bash scripts/install.sh" >&2
  exit 1
fi

PIDS=()
cleanup() {
  echo ""
  echo "Đang dừng các dịch vụ..."
  for pid in "${PIDS[@]}"; do
    kill "$pid" 2>/dev/null || true
  done
  wait 2>/dev/null || true
}
trap cleanup EXIT INT TERM

echo "Khởi chạy FastAPI..."
(cd "$APP_PY" && exec .venv/bin/python main.py) &
PIDS+=($!)

if [ "$WITH_WORKER" -eq 1 ]; then
  echo "Khởi chạy Queue Worker (recommendations)..."
  (cd "$APP_PHP" && exec php artisan queue:listen recommendations --timeout=0 --rest=3) &
  PIDS+=($!)
fi

echo "Khởi chạy Laravel tại http://${HOST}:${PORT} (Ctrl+C để dừng)..."
echo "Trang demo gợi ý: http://${HOST}:${PORT}/demo"
(cd "$APP_PHP" && exec php artisan serve --host="$HOST" --port="$PORT") &
PIDS+=($!)

wait -n "${PIDS[@]}"
