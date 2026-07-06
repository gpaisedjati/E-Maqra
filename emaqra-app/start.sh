#!/bin/bash
# Startup script for E-Maqra' PHP app on Replit

set -e

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
DB_FILE="$APP_DIR/emaqra.sqlite"
HTDOCS="$APP_DIR/htdocs"
PHP_BIN="$HOME/.nix-profile/bin/php"
PORT="${PORT:-3000}"

# Create SQLite DB if it doesn't exist
if [ ! -f "$DB_FILE" ]; then
  echo "Database tidak ditemukan, membuat database..."
  python3 "$APP_DIR/setup_db.py"
fi

echo "Starting E-Maqra' on port $PORT..."
echo "URL: http://localhost:$PORT/emaqra"

# PHP built-in server — router handles the base path
exec "$PHP_BIN" -S "0.0.0.0:$PORT" -t "$HTDOCS" "$APP_DIR/router.php" 2>&1
