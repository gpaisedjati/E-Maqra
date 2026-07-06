#!/bin/bash
# Startup script for E-Maqra' PHP app on Replit

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
DB_FILE="$APP_DIR/emaqra.sqlite"
HTDOCS="$APP_DIR/htdocs"
PORT="${PORT:-5000}"

# Find PHP binary
PHP_BIN="$(command -v php 2>/dev/null \
  || ls ~/.nix-profile/bin/php 2>/dev/null \
  || find /nix/store -maxdepth 4 -name 'php' -type f 2>/dev/null | grep -v phar | head -1)"

if [ -z "$PHP_BIN" ]; then
  echo "ERROR: PHP not found. Run: nix-env -iA nixpkgs.php80"
  exit 1
fi

# Create SQLite DB if it doesn't exist
if [ ! -f "$DB_FILE" ]; then
  echo "Database tidak ditemukan, membuat database..."
  python3 "$APP_DIR/setup_db.py"
fi

echo "Starting E-Maqra' on port $PORT..."
echo "PHP: $PHP_BIN"
echo "URL: http://localhost:$PORT/emaqra"

exec "$PHP_BIN" -S "0.0.0.0:$PORT" -t "$HTDOCS" "$APP_DIR/router.php" 2>&1
