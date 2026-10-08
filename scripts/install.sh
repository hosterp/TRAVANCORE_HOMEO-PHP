#!/usr/bin/env bash
# Bootstrap Laravel 11 and merge HOMEO custom overlay.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

if ! command -v composer >/dev/null 2>&1; then
  echo "Composer not found. Install PHP 8.2+ and Composer, then re-run."
  echo "  Ubuntu: sudo apt install php-cli php-mbstring php-xml php-curl php-zip php-pgsql composer"
  exit 1
fi

if [ ! -f "$ROOT/artisan" ] || [ ! -f "$ROOT/vendor/autoload.php" ]; then
  echo "Creating Laravel 11 application..."
  TMP="$(mktemp -d)"
  composer create-project laravel/laravel "$TMP" "^11.0" --no-interaction --prefer-dist --no-blocking

  # Preserve our custom/ scripts docs docker
  shopt -s dotglob
  for item in "$ROOT"/*; do
    base="$(basename "$item")"
    case "$base" in
      custom|scripts|docs|docker-compose.yml|Dockerfile|README.md|.git|.gitignore) ;;
      *) rm -rf "$item" 2>/dev/null || true ;;
    esac
  done
  cp -a "$TMP"/* "$ROOT"/
  cp -a "$TMP"/.[!.]* "$ROOT"/ 2>/dev/null || true
  rm -rf "$TMP"
fi

echo "Merging HOMEO custom overlay..."
if [ -d "$ROOT/custom" ]; then
  cp -a "$ROOT/custom/." "$ROOT"/
fi

echo "Installing extra packages..."
composer require laravel/sanctum spatie/laravel-permission --no-interaction

php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider" --no-interaction 2>/dev/null || true

if [ ! -f "$ROOT/.env" ]; then
  cp "$ROOT/.env.example" "$ROOT/.env"
  php artisan key:generate --no-interaction
fi

chmod +x "$ROOT/scripts/install.sh" 2>/dev/null || true

echo "Install complete. Run: php artisan migrate --seed && php artisan serve --port=8088"
