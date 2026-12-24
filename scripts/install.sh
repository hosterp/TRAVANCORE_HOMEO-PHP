#!/usr/bin/env bash
# Bootstrap Laravel 11. Existing project files are never deleted or overwritten by custom/.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

FRESH=0

# Only scaffold when the project is empty.
if [ ! -f "$ROOT/artisan" ] && [ ! -f "$ROOT/composer.json" ] && [ ! -d "$ROOT/app" ]; then
  FRESH=1
fi

if [ "$FRESH" = "1" ] || [ ! -f "$ROOT/vendor/autoload.php" ]; then
  if ! command -v composer >/dev/null 2>&1; then
    echo "Composer not found. Install PHP 8.2+ and Composer, then re-run."
    echo "  Ubuntu: sudo apt install php-cli php-mbstring php-xml php-curl php-zip php-mysql composer"
    exit 1
  fi
fi

if [ "$FRESH" = "1" ]; then
  echo "Creating Laravel 11 application..."
  TMP="$(mktemp -d)"
  composer create-project laravel/laravel "$TMP" "^11.0" --no-interaction --prefer-dist --no-blocking

  # Preserve our custom/ scripts docs
  shopt -s dotglob
  for item in "$ROOT"/*; do
    base="$(basename "$item")"
    case "$base" in
      custom|scripts|docs|README.md|.git|.gitignore) ;;
      *) rm -rf "$item" 2>/dev/null || true ;;
    esac
  done
  cp -a "$TMP"/* "$ROOT"/
  cp -a "$TMP"/.[!.]* "$ROOT"/ 2>/dev/null || true
  rm -rf "$TMP"

  echo "Merging HOMEO custom overlay into fresh scaffold..."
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

  echo "Install complete. Run: php artisan migrate --seed && php artisan serve --port=8088"
else
  echo "Existing project detected: custom/ overlay skipped, current files kept."
  if [ ! -f "$ROOT/vendor/autoload.php" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist
  fi
  echo "Dependencies ready. Existing files were not changed."
fi

chmod +x "$ROOT/scripts/install.sh" 2>/dev/null || true
